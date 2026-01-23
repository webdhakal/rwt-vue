<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use App\Traits\HasSlugAndUuid;
use Illuminate\Database\Eloquent\Prunable;
use Modules\Admin\Entities\Vendor;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Enums\StockStatusEnum;
use Modules\General\Entities\Meta;

class Product extends Model
{
    use SoftDeletes, Prunable;

    protected $fillable = [
        'name',
        'slug',
        'status',
        'sku',
        'brand_id',
        'has_variant',
        'badge_id',
        'is_featured',
        'is_published',
        'addedable_type',
        'addedable_id',
        'short_description',
        'description',
        'summary',
        'specifications',
        'features',
        'user_id',
        'custom_fields'
    ];

    protected static $hasRelations = ['variants', 'categories', 'tags', 'meta', 'campaign', 'unit', 'shippings', 'reviews'];
    protected static $hasBelongsToRelations = []; //['brand', 'vendor', 'badge'];

    protected $casts = [
        'features'       => 'array',
        'specifications' => 'array',
        'is_featured'    => 'boolean',
        'is_published'   => 'boolean',
        'has_variant'    => 'boolean'
    ];

    protected static array $filterableColumns = [
        'name',
        'sku',
        'code',
        'status',
        'created_at',
        'brand.id',
        'vendor.id',
        'categories.id',
        'tags.id'
    ];

    protected static array $columnMappings = [
        'brand.id' => [
            'brand.uuid'
        ],
        'vendor.id' => [
            'vendor.uuid'
        ],
        'categories.id' => [
            'categories.uuid'
        ],
        'tags.id' => [
            'tags.uuid'
        ]
    ];

    protected static array $searchableColumns = ['name', 'code', 'sku'];

    protected $with = ['variants', 'reviews.user', 'categories'];

    protected $appends = ['in_wishlist'];

    protected static function booted()
    {
        parent::booted();

        static::addGlobalScope('min_prices', function ($query) {
            $query
                ->withMin('variants', 'price')
                ->withMin('variants', 'base_price');
        });

        static::creating(function ($product) {
            $product->generateProductCode();
            // $product->handleVendorColumn();
        });

        static::deleting(function ($product) {
            // Delete cart items for all variants of this product
            $variantIds = $product->variants()->pluck('id'); // get all variant ids

            CartItem::whereIn('variant_id', $variantIds)->delete();
        });
    }

    public function prunable()
    {
        // This will be used when you run `php artisan model:prune`
        return static::where('deleted_at', '!=', null); // example
    }

    protected function prune()
    {
        // Delete cart items for all variants of this product
        $variantIds = $this->variants()->pluck('id'); // get all variant ids
        CartItem::whereIn('variant_id', $variantIds)->delete();
    }

    protected function handleVendorColumn()
    {
        $auth = request()->auth;
        if (!$auth || !$auth->hasRole('vendor')) {
            return;
        }

        $this->fill(['user_id' => $auth->id]);
    }

    protected function generateProductCode()
    {
        if (!$this->code) {
            if (method_exists($this, 'brand') && !$this->relationLoaded('brand')) {
                $this->load('brand');
            }

            $this->code = Str::upper(
                substr(preg_replace('/[^A-Z0-9]/', '', $this->brand?->name), 0, 3) .
                    substr(preg_replace('/[^A-Z0-9]/', '', $this->name), 0, 3) .
                    Str::random(6)
            );

            if (Product::where('code', $this->code)->exists()) {
                $this->generateProductCode();
            }
        }
    }

    public function meta()
    {
        return $this->morphOne(Meta::class, 'metaable');
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class, 'badge_id');
    }

    public function wishlistItems()
    {
        return $this->hasMany(WishlistItem::class, 'product_id');
    }

    public function getInWishlistAttribute()
    {
        $userId = Auth::id();

        if (! $userId) {
            return false;
        }

        return WishlistItem::whereHas('wishlist', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
            ->where('product_id', $this->id)
            ->exists();
    }

    public function campaign(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_product', 'product_id', 'campaign_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_id');
    }

    public function getAvgRatingAttribute(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 2);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tag', 'product_id', 'tag_id');
    }

    public function units(): HasOneThrough
    {
        return $this->hasOneThrough(Unit::class, ProductUom::class, 'product_id', 'id', 'id', 'unit_id');
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class, 'product_id');
    }

    public function getMarginAttribute()
    {
        $baseTotal = $this->variants->sum('base_price');
        $profit = $this->variants->sum('price') - $baseTotal;

        return $baseTotal > 0
            ? ($profit / $baseTotal) * 100
            : 0;
    }

    public function getBasePriceAttribute()
    {
        return $this->variants_min_base_price;
    }

    public function getPriceAttribute()
    {
        return $this->variants_min_price;
    }

    public function getIsBackorderAttribute(): bool
    {
        // A product allows backorder if AT LEAST ONE variant has is_backorder = true
        return $this->variants->contains(fn($variant) => (bool) $variant->is_backorder);
    }

    public function getStockAttribute(): int
    {
        // Total stock across all variants
        return $this->variants->sum('stock');
    }

    public function getStockStatusAttribute(): string
    {
        $lowStockThreshold = (int) (get_static_option('stock_count') ?? 10);
        $backorderEnabled  = $this->is_backorder; // Uses the accessor above

        $totalStock = $this->stock; // Uses the getStockAttribute accessor

        // Default to out of stock
        $status = StockStatusEnum::OUT_OF_STOCK;

        // 1. Backorder: stock <= 0 but backorder is allowed on at least one variant
        if ($totalStock <= 0 && $backorderEnabled) {
            $status = StockStatusEnum::BACKORDER;
        }
        // 2. Low stock: stock is low but still > 0
        elseif ($totalStock > 0 && $totalStock < $lowStockThreshold) {
            $status = StockStatusEnum::LOW_STOCK;
        }
        // 3. In stock: stock >= threshold (or threshold is 0)
        elseif ($totalStock > 0) {
            $status = StockStatusEnum::IN_STOCK; // assuming you have this enum case
        }
        // Otherwise remains OUT_OF_STOCK

        return Str::of($status->value)
            ->replace(['_', '-'], ' ')
            ->title();
    }

    public function getAttributesAttribute()
    {
        return $this->variants
            ->pluck('variant_attributes')
            ->flatten(1)
            ->filter(fn($attr) => is_array($attr) && isset($attr['name'], $attr['values']))
            ->groupBy('name')
            ->map(function ($items, $name) {
                return [
                    'name'   => $name,
                    'values' => $items
                        ->pluck('values')
                        ->flatten(1)
                        ->filter(fn($value) => is_array($value) && isset($value['code']))
                        ->unique('code')
                        ->values(),
                ];
            })
            ->values();
    }

    public function getColorCodesAttribute()
    {
        return $this->variants->pluck('color.color_code')->filter()->unique()->values();
    }

    public function getSizeCodesAttribute()
    {
        return $this->variants->pluck('size.size_code')->filter()->unique()->values();
    }

    public function shippings()
    {
        return $this->belongsToMany(ShippingClass::class, 'product_shipping', 'product_id', 'shipping_class_id');
    }

    public function getShippingMethodsAttribute()
    {
        return $this->shippings()->pluck('name')->filter()->unique()->values();
    }

    public function highlights()
    {
        return $this->hasMany(ProductHighlight::class, 'product_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_category', 'product_id', 'category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(User::class);
    }

    public function getPriceRangeAttribute()
    {
        $variants = $this->variants()
            ->with('companyPricing')
            ->where('status', 1)
            ->get();

        $prices = $variants->map(fn($v) => $v->price);

        if ($prices->isEmpty()) {
            return null;
        }

        $min = $prices->min();
        $max = $prices->max();

        return $min == $max
            ? number_format($min, 2)
            : number_format($min, 2) . ' - ' . number_format($max, 2);
    }

    public function getRelatedProductsAttribute()
    {
        if (!request()->routeIs(['api.public.products.show'])) {
            return [];
        }

        return static::whereHas('categories', function ($query) {
            $query->whereIn('category_id', $this->categories->pluck('id'))
                ->where('product_id', '!=', $this->id);
        })
            ->limit(10)
            ->get();
    }

    public function scopeAdvanceSearch($query, array $filters)
    {
        // 🔍 Search by name, brand or variant
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhereHas('categories', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                            ->orWhere('slug', 'like', "%$search%");
                    });
            });
        }

        // 📦 Filter by category
        if (!empty($filters['categories'])) {
            $lastCategorySlug = Arr::wrap(Arr::last($filters['categories']));
            $categoryIds = DB::select("
                    WITH RECURSIVE category_tree AS (
                        SELECT id, parent_id
                        FROM categories
                        WHERE slug = ?

                        UNION ALL

                        SELECT c.id, c.parent_id
                        FROM categories c
                        INNER JOIN category_tree ct ON ct.id = c.parent_id
                    )
                    SELECT id FROM category_tree
                ", $lastCategorySlug);

            $categoryIds = collect($categoryIds)->pluck('id');
            $query->whereHas('categories', fn($q) => $q->whereIn('id', $categoryIds));
        }

        // 🏷️ Filter by tag
        if (!empty($filters['tags'])) {
            $query->whereHas('tags', fn($q) => $q->whereIn('slug', $filters['tags']));
        }

        // 🏷️ Filter by tag
        if (!empty($filters['brands'])) {
            $query->whereHas('brand', fn($q) => $q->whereIn('slug', $filters['brands']));
        }

        // 🏷️ Filter by vendor
        if (!empty($filters['vendor'])) {
            $query->whereHas('vendor', fn($q) => $q->where('uuid', $filters['vendor']));
        }

        // ⭐ Filter by rating
        if (!empty($filters['rating'])) {
            $query->whereHas('reviews', function ($q) use ($filters) {
                $q->selectRaw('product_id, AVG(rating) as avg_rating')
                    ->groupBy('product_id')
                    ->havingRaw('AVG(rating) >= ?', [$filters['rating']]);
            });
        }

        // 💵 Filter by price range (using variants)
        if (!empty($filters['price_range'])) {
            $query->whereHas('variants', function ($q) use ($filters) {
                $q->whereBetween('price', $filters['price_range']);
            });
        }

        // ↕️ Sort by price (via variant min price)
        if (!empty($filters['sort_by']) && in_array($filters['sort_by'], ['price_low', 'price_high'])) {
            $query->withMin('variants', 'price');
            $query->orderBy(
                'variants_min_price',
                $filters['sort_by'] === 'price_low' ? 'asc' : 'desc'
            );
        }

        // if (!empty($filters['badges']) && is_array($filters['badges'])) {
        //     $query->where(function ($q) use ($filters) {
        //         foreach ($filters['badges'] as $badge) {
        //             $q->orWhereJsonContains('badges', $badge);
        //         }
        //     });
        // }

        if (!empty($filters['badges']) && is_array($filters['badges'])) {
            $query->whereHas('badge', function ($q) use ($filters) {
                $q->whereIn('slug', $filters['badges']);
            });
        }

        if (!empty($filters['colors']) && is_array($filters['colors'])) {
            $query->whereHas('variants.color', function ($q) use ($filters) {
                $q->whereIn('slug', $filters['colors']);
            });
        }

        if (!empty($filters['sizes']) && is_array($filters['sizes'])) {
            $query->whereHas('variants.size', function ($q) use ($filters) {
                $q->whereIn('size_code', $filters['sizes']);
            });
        }

        // if (!empty($filters['is_parent_cat']) && isset($filters['categories']) && is_array($filters['categories'])) {
        //     $category = Category::where('slug', $filters['categories'][0])->first();
        //     $child = $category->child()->pluck('slug')->toArray();
        //     $query->whereHas('categories', fn($q) => $q->whereIn('slug', $child));
        // }

        return $query;
    }
}
