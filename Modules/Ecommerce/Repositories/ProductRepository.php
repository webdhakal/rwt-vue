<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProductRepositoryInterface;
use Modules\Ecommerce\Entities\Product;
use App\Base\BaseRepository;
use Illuminate\Support\Facades\Cache;
use Modules\Admin\Entities\User;
use Modules\Admin\Entities\Vendor;
use Modules\Ecommerce\Entities\Badge;
use Modules\Ecommerce\Entities\Brand;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Color;
use Modules\Ecommerce\Entities\ProductReview;
use Modules\Ecommerce\Entities\ProductVariant;
use Modules\Ecommerce\Entities\Size;
use Modules\Ecommerce\Entities\Tag;

class ProductRepository extends BaseRepository implements ProductRepositoryInterface
{
    public function __construct(Product $model)
    {
        parent::__construct($model);
    }

    public function findByCode(string $code)
    {
        return $this->model->whereCode($code)->first();
    }

    public function findByIdentifier(string $id): ?Product
    {
        return $this->model
            ->when(
                isUuid($id),
                fn($q) =>
                $q->where('uuid', $id),
                fn($q) =>
                $q->where('slug', $id)
                    ->orWhere('code', $id)
                    ->orWhere('sku', $id)
            )
            ->first();
    }

    public function getSidebarHavingProducts()
    {
        return Cache::remember('sidebar_product_filters', now()->addDays(10), function () {
            $attributes = Product::whereHas('variants')
                ->with('variants')
                ->get()
                ->flatMap(fn($product) => $product->attributes)
                ->groupBy('name')
                ->map(function ($items, $name) {
                    return [
                        'name' => $name,
                        'values' => $items
                            ->flatMap(fn($item) => $item['values'])
                            ->unique('code')
                            ->values(),
                    ];
                })
                ->values()
                ->toArray();


            // BRANDS
            $brands = Brand::whereHas('products')
                ->select('name', 'slug')
                ->distinct()
                ->get();

            // BADGES
            $badges = Badge::whereHas('products')
                ->select('name', 'slug')
                ->distinct()
                ->get();

            // CATEGORIES
            $categories = Category::whereHas('productCategories')
                ->select('name', 'slug')
                ->distinct()
                ->get();

            // TAGS
            $tags = Tag::whereHas('products')
                ->select('name', 'slug')
                ->distinct()
                ->get();

            // PRICE RANGE (only variants that belong to products)
            $priceRange = ProductVariant::whereHas('product')
                ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
                ->first();

            // AVERAGE RATING
            $rating = ProductReview::whereHas('product')
                ->avg('rating') ?? 0;

            // VENDORS (limit 10)
            $vendors = User::whereHas('products')
                ->select('id', 'name')
                ->whereHas('roles', function ($query) {
                    $query->whereIn('name', ['vendor', 'superadmin', 'admin']);
                })
                ->distinct()
                ->limit(10)
                ->get();

            return [
                'attributes' => $attributes,
                'brands'     => $brands,
                'badges'     => $badges,
                'categories' => $categories,
                'tags'       => $tags,
                'rating'     => round($rating, 2),
                'price'      => [
                    'min' => $priceRange->min_price,
                    'max' => $priceRange->max_price,
                ],
                'vendors'    => $vendors ?? [],
            ];
        });
    }
}
