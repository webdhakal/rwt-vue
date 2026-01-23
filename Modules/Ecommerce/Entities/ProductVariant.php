<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Events\InventoryUpdatedEvent;
use Illuminate\Support\Str;
use Modules\Admin\Entities\Company;
use Modules\Admin\Entities\CompanyPricing;

class ProductVariant extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'name',
        'product_id',
        'cost_price',
        'price',
        'base_price',
        'status',
        'stock',
        'sku_suffix',
        'is_backorder',
        'unit_weight',
        'previous_price',
        'cost_per_item'
    ];

    protected $casts = [
        'status'       => 'boolean',
        'stock'        => 'integer',
        'cost_price'   => 'decimal:2',
        'price'        => 'decimal:2',
        'base_price'   => 'decimal:2',
        'is_backorder' => 'boolean',
    ];

    public static function booted()
    {
        parent::booted();

        static::created(function ($variant) {
            if (request()->has('sku_suffix') && !request()->filled('sku_suffix')) {
                $variant->fill(['sku_suffix' => Str::suffix(request('sku_suffix'), $variant->id)]);
            }

            InventoryUpdatedEvent::dispatch($variant, 'Add Product',  $variant->stock);
        });

        static::updated(function ($variant) {
            if ($variant->isDirty('stock')) {
                InventoryUpdatedEvent::dispatch($variant, 'Update Product',  $variant->stock);
            }
        });

        static::deleted(function ($variant) {
            InventoryUpdatedEvent::dispatch($variant, 'Delete Product',  $variant->stock);
        });
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class, 'variant_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class, 'variant_id');
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }

    public function size()
    {
        return $this->belongsTo(Size::class);
    }

    public function getVariantAttributesAttribute()
    {
        if ($this->name === 'Default') {
            return collect();
        }

        $segments = collect(explode('-', $this->name))
            ->map(fn($s) => strtolower(trim($s)))
            ->filter()
            ->values()
            ->toArray();

        $values = AttributeValue::with('attribute')
            ->get()
            ->filter(function ($av) use ($segments) {
                $text = strtolower(trim($av->custom_fields['text'] ?? ''));
                $code = strtolower(trim($av->custom_fields['code'] ?? ''));

                return in_array($text, $segments, true) ||
                    in_array($code, $segments, true);
            });

        if ($values->isEmpty()) {
            return collect();
        }

        return $values
            ->groupBy('attribute_id')
            ->map(function ($group) {
                return [
                    'name'   => $group->first()->attribute->name,
                    'values' => $group->pluck('custom_fields')->values(),
                ];
            })
            ->values();
    }

    public function companyPricing()
    {
        return $this->hasOne(CompanyPricing::class, 'variant_id');
    }

    public function getPriceAttribute()
    {
        if (!request()->auth) {
            return $this->attributes['price'];
        }

        $company = request()->auth?->company()?->first();

        if (!$company) {
            return $this->attributes['price'];
        }

        $companyPricing = $this->companyPricing()->where('company_id', $company->id)->first();

        return $companyPricing?->price ?? $this->attributes['price'];
    }

    // public function getBasePriceAttribute()
    // {
    //     return $this->companyPricing?->base_price ?? $this->base_price;
    // }

    // public function getCostPerItemAttribute()
    // {
    //     return $this->companyPricing?->cost_per_item ?? $this->cost_per_item;
    // }
}
