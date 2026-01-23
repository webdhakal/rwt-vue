<?php

namespace App\Http\Controllers\Api;

use App\Base\BaseController as Controller;
use App\Http\Resources\Page\HomeResource;
use App\Http\Resources\Page\ProductResource as ProductPageResource;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Transformers\ProductResource;
use Modules\General\Entities\Banner;
use Modules\General\Entities\Page;
use Modules\General\Entities\Section;
use stdClass;

class FrontController extends Controller
{
    public function __construct() {}

    public function home()
    {
        $product = new stdClass;

        $product->banners = Banner::active()->get();
        // $product->page    = Page::where('template', 'productpage')->with('sections')->first();

        // $product->featuredProducts = Product::query()
        //     ->where('is_featured', true)
        //     ->where('is_published', true)
        //     ->orderBy('id', 'desc')
        //     ->take(4)
        //     ->get();

        $product->featuredProducts = Section::active()
            ->where('section_type', 'featured_product')
            ->orderBy('order', 'asc')
            ->take(4)
            ->get();

        $product->productsGroupedByCategory = Category::query()
            ->with([
                'productCategories' => fn($q) => $q->where('is_featured', true)
                    ->orderBy('id', 'desc')->take(8)
            ])
            ->whereHas('productCategories')
            ->select('id', 'name', 'slug')
            ->where('status', true)
            ->whereNull('parent_id')
            ->whereIsParent(true)
            ->orderBy('order', 'asc')
            ->take(8)
            ->get()
            ->map(fn($cat) => [
                'category_name' => $cat->name,
                'category_slug' => $cat->slug,
                'products'      => ProductResource::collection($cat->productCategories)
            ]);

        $payload = ProductPageResource::make($product);

        return $this->successResponse($payload);
    }

    public function product()
    {
        $product = new stdClass;

        $product->banners = Banner::active()->get();
        // $product->page    = Page::where('template', 'productpage')->with('sections')->first();

        // $product->featuredProducts = Product::query()
        //     ->where('is_featured', true)
        //     ->where('is_published', true)
        //     ->orderBy('id', 'desc')
        //     ->take(4)
        //     ->get();

        $product->featuredProducts = Section::active()
            ->where('section_type', 'featured_product')
            ->orderBy('order', 'asc')
            ->take(4)
            ->get();

        $product->productsGroupedByCategory = Category::query()
            ->where('status', true)                     // only active categories
            ->whereHas('productCategories', function ($q) {
                $q->where('is_featured', true);         // only categories that have featured products
            })
            ->with([
                'parent.parent.parent.parent',
                'productCategories' => function ($q) {
                    $q->where('is_featured', true)
                        ->orderByDesc('id')
                        ->take(8);
                }
            ])
            ->select('id', 'name', 'slug', 'parent_id', 'order')
            ->orderBy('order')
            ->get()
            ->groupBy(function ($category) {
                return $category->root_category->id;
            })
            ->map(function ($categories) {
                $root = $categories->first()->root_category;

                $products = $categories
                    ->pluck('productCategories')
                    ->flatten()
                    ->unique('id')
                    ->take(12);

                return [
                    'category_name' => $root->name,
                    'category_slug' => $root->slug,
                    'products'      => ProductResource::collection($products),
                ];
            })
            ->values()                                  // reset numeric keys
            ->take(8);

        $payload = ProductPageResource::make($product);

        return $this->successResponse($payload);
    }
}
