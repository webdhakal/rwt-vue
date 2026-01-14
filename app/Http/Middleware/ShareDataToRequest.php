<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Ecommerce\Entities\Category;
use Symfony\Component\HttpFoundation\Response;

class ShareDataToRequest
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!str_contains($request->path(), 'admin')) {

            $categories = Category::query()
                ->with('subcategories')
                // ->whereHas('productCategories') // Only include categories that have related products
                ->where('status', 1)
                ->whereNull('parent_id')
                ->get();
                
                if ($categories->isEmpty()) {
                    $categories = [];
                }

            // Share header data with request
            $request->attributes->set('categories', $categories);
        }
        return $next($request);
    }
}
