<?php

namespace Modules\General\Services;

use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class GlobalSearchService
{
    public function search(string $keyword): array
    {
        $cacheKey = "search:{$keyword}";

        // Check cache (modern)
        if (Redis::exists($cacheKey)) {
            return json_decode(Redis::get($cacheKey), true);
        }

        // Save search history
        $this->trackSearch($keyword);

        $results = [
            'products'   => Product::search($keyword)->take(10)->get(),
            'categories' => Category::search($keyword)->take(10)->get(),
            'tags'       => Tag::search($keyword)->take(10)->get(),
        ];

        // Cache results for 1 hour
        Redis::setex($cacheKey, 3600, json_encode($results));

        return $results;
    }

    private function trackSearch(string $keyword): void
    {
        // Store in database AND Redis
        DB::table('search_histories')->insert([
            'keyword'     => $keyword,
            'device_id'   => request()->device_id,
            'user_id'     => Auth::id(),
            'ip'          => request()->ip(),
            'searched_at' => now(),
        ]);

        Redis::lpush("history:" . (Auth::id() ?? request()->device_id), $keyword);
        Redis::ltrim("history:" . (Auth::id() ?? request()->device_id), 0, 20);
    }
}
