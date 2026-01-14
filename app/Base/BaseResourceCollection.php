<?php

namespace App\Base;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BaseResourceCollection extends ResourceCollection
{
    /**
     * The key to wrap the collection data.
     *
     * @var string
     */
    protected string $wrapKey = 'data';

    /**
     * Transform the resource collection into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return array_merge(
            [
                'pagination' => $this->appendWithPagination(),
                // 'metadata'   => $this->appendMetadata(),
            ],
            $this->wrapCollection()
        );
    }

    /**
     * Wrap the collection with the specified key.
     *
     * @return array
     */
    protected function wrapCollection(): array
    {
        return [$this->wrapKey => $this->collection];
    }

    /**
     * Append pagination data to the resource collection.
     *
     * @return array
     */
    protected function appendWithPagination(): array
    {
        if ($this->resource instanceof \Illuminate\Pagination\AbstractPaginator) {
            return [
                'total' => $this->total(),
                'count' => $this->count(),
                'per_page' => $this->perPage(),
                'current_page' => $this->currentPage(),
                'total_pages' => $this->lastPage(),
                'has_more' => $this->hasMorePages(),
            ];
        }

        return ['count' => $this->collection->count()];
    }

    /**
     * Append additional metadata to the response
     *
     * @return array
     */
    protected function appendMetadata(): array
    {
        return [
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Customize the collection response
     *
     * @param Request $request
     * @param \Illuminate\Http\JsonResponse $response
     * @return void
     */
    public function withResponse($request, $response)
    {
        $response->header('X-Collection-Type', class_basename($this));
    }
}
