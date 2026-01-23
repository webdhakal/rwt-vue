<?php

namespace App\Base;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Admin\Entities\User;
use Modules\Admin\Transformers\AddedByResource;
use Modules\Ecommerce\Entities\Product;
use Modules\General\Entities\Address;
use Modules\General\Transformers\AddressResource;
use Modules\General\Transformers\MetaResource;
use Modules\General\Transformers\SpatieMediaResource;

class BaseJsonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $custom = array_merge(
            $this->appendedInitials(),
            $this->appendedResource($request),
            $this->appendedCustomFields(),
            $this->appendedFiles(),
            $this->appendAddedBy(),
            $this->appendAddress(),
            $this->appendAdditionalRelations(),
            $this->appendedDateTimeData()
        );

        return $custom;
    }

    protected function appendedResource(Request $request): array
    {
        return $this->resource ? $this->resource->toArray() : [];
    }

    protected function appendedCustomFields(): array
    {
        $customFields = $this->custom_fields ?? [];

        foreach ($this->getHidden() as $key) {
            if (Str::contains($key, '.')) {
                $childKey = Str::after($key, '.');
                unset($customFields[$childKey]);
            } else {
                unset($customFields[$key]);
            }
        }

        return collect($customFields)
            ->mapWithKeys(fn($value, $key) => [$key => $value])
            ->toArray();
    }

    public function getInitialsAttribute()
    {
        return strtoupper(substr($this->name, 0, 2));
    }

    protected function appendedInitials(): array
    {
        if (blank($this->initials)) {
            return [];
        }

        return [
            'initials' => $this->initials,
        ];
    }

    /**
     * Final working version - no more empty array at index 0
     */
    protected function appendedFiles(): array
    {
        $media = [];

        // Main model media (top-level "files")
        if ($this->resource instanceof Model && method_exists($this->resource, 'hasMedia')) {
            $mainMedia = $this->getMediaForModel($this->resource);
            if (!empty($mainMedia)) {
                // Merge all collections directly under top-level (e.g. "files" => [...])
                $media = array_merge($media, $mainMedia);
            }
        }

        // Media from loaded relations
        foreach ($this->getRelations() as $relationName => $related) {
            if (Str::endsWith($relationName, 'able')) {
                continue;
            }

            // Single related model
            if ($related instanceof Model && method_exists($related, 'hasMedia') && $related->hasMedia()) {
                $relatedMedia = $this->getMediaForModel($related);
                if (!empty($relatedMedia)) {
                    $media[$relationName] = $relatedMedia;
                }
            }

            // Collection of related models
            elseif ($related instanceof Collection || is_array($related)) {
                $items = $related instanceof Collection ? $related : collect($related);

                $relationMedia = [];

                foreach ($items as $item) {
                    if ($item instanceof Model && method_exists($item, 'hasMedia') && $item->hasMedia()) {
                        $itemMedia = $this->getMediaForModel($item);
                        if (!empty($itemMedia)) {
                            // Each related model's media becomes an object in the array
                            $relationMedia[] = $itemMedia;
                        }
                    }
                }

                if (!empty($relationMedia)) {
                    $media[$relationName] = $relationMedia;
                }
            }
        }

        return $media;
    }

    /**
     * Get media collections as arrays (resolved early to prevent empty [] bugs)
     */
    protected function getMediaForModel(Model $model): array
    {
        if (!method_exists($model, 'getRegisteredMediaCollections')) {
            return [];
        }

        $media = [];

        foreach ($model->getRegisteredMediaCollections() as $collection) {
            $name = $collection->name;

            if (!$model->hasMedia($name)) {
                continue;
            }

            // URL-only collections (avatar, brand, file)
            if (in_array($name, $this->getUrlOnlyCollection(), true)) {
                $media[$name] = $model->getFirstMediaUrl($name);
                continue;
            }

            // Full media resource(s) - resolve to array immediately
            if ($collection->singleFile) {
                $mediaItem = $model->getFirstMedia($name);
                if ($mediaItem) {
                    $media[$name] = (new SpatieMediaResource($mediaItem))->toArray(request());
                }
            } else {
                $mediaItems = $model->getMedia($name);
                if ($mediaItems->isNotEmpty()) {
                    $media[$name] = SpatieMediaResource::collection($mediaItems)->toArray(request());
                }
            }
        }

        return $media;
    }

    private function getUrlOnlyCollection(): array
    {
        return ['avatar', 'brand', 'file', 'image'];
    }

    protected function appendAdditionalRelations(): array
    {
        return [
            'meta' => MetaResource::make(
                $this->whenLoaded('meta')
            ),
        ];
    }

    protected function appendAddedBy(): array
    {
        return $this->addedable ? ['added_by' => AddedByResource::make($this->addedable)] : [];
    }

    protected function appendAddress(): array
    {
        // Prevent recursion
        if ($this->resource instanceof Address) {
            return [];
        }

        if ($this->resource->relationLoaded('address')) {
            return [
                'address' => AddressResource::make(
                    $this->whenLoaded('address')
                ),
            ];
        }

        if ($this->resource->relationLoaded('addresses')) {
            return [
                'addresses' => AddressResource::collection(
                    $this->whenLoaded('addresses')
                ),
            ];
        }

        return [];
    }

    protected function appendedDateTimeData(): array
    {
        return [
            'created_at' => $this->when($this->created_at, fn() => $this->created_at),
            'updated_at' => $this->when($this->updated_at, fn() => $this->updated_at),
        ];
    }

    public function withResponse($request, $response)
    {
        $response->header('X-Resource-Type', class_basename($this->resource));
    }
}
