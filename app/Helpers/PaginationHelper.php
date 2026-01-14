<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class PaginationHelper
{
    public static function paginateRawQuery(string $mainQuery, string $countQuery, int $perPage = 15)
    {
        $page   = request('page', 1);
        $offset = ($page - 1) * $perPage;

        // Get total from count query
        $total = DB::selectOne($countQuery)->total;

        // Inject LIMIT/OFFSET into main query
        $paginatedQuery = "{$mainQuery} LIMIT {$perPage} OFFSET {$offset}";
        $results = DB::select($paginatedQuery);

        // Create paginator
        $paginator = new LengthAwarePaginator(
            collect($results),
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return [
            'data' => $paginator->items(),
            'pagination' => [
                'total'         => $paginator->total(),
                'count'         => $paginator->count(),
                'per_page'      => $paginator->perPage(),
                'current_page'  => $paginator->currentPage(),
                'total_pages'   => $paginator->lastPage(),
                'has_more'      => $paginator->hasMorePages(),
            ]
        ];
    }
}
