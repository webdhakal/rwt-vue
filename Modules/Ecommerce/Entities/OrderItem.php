<?php

namespace Modules\Ecommerce\Entities;

use App\Traits\HasSlugAndUuid;
use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Modules\Ecommerce\Classes\CartManager;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\Ecommerce\Events\InventoryUpdatedEvent;
use Modules\General\Events\HandleLoyaltyTransactionEvent;

class OrderItem extends Model
{
    use HasFactory, HasSlugAndUuid;

    protected $slug = false;

    protected $fillable = [
        'order_id',
        'variant_id',
        'quantity',
        'product_stubs',
        'unit_amount',
        'total_amount'
    ];

    protected $casts = [
        'quantity'      => 'integer',
        'unit_amount'   => 'float',
        'total_amount'  => 'float',
        'product_stubs' => 'array',
    ];

    public static function booted()
    {
        parent::booted();

        static::creating(function ($orderItem) {
            // Store product snapshot when item is created
            $orderItem->storeProductStub();
        });

        static::created(function ($orderItem) {
            InventoryUpdatedEvent::dispatch($orderItem->variant, 'Order Placed', $orderItem['quantity']);

            // removed cart items when order is placed and request has from_cart key
            if (request()->has('from_cart')) {
                (new CartManager($orderItem->order->orderable))->clearCart();
            }

            //delete only selected cart items
            if (request()->has('cart_items') && is_array(request()->cart_items)) {
                (new CartManager($orderItem->order->orderable))->deleteMultipleItem(request()->cart_items);
            }
        });

        static::updated(function ($orderItem) {
            InventoryUpdatedEvent::dispatch($orderItem->variant, 'Order Updated', $orderItem['quantity']);
        });
    }

    /**
     * Store product and variant snapshot.
     */
    public function storeProductStub(): void
    {
        $variant = $this->variant;
        $product = $this->variant->product;

        if ($product && $variant) {
            $this->product_stubs = [
                'product' => [
                    'uuid' => $product->uuid,
                    'name' => $product->name,
                    'sku'  => $product->sku,
                    'code' => $product->code,
                    'slug' => $product->slug
                ],
                'variant' => [
                    'uuid'           => $variant->uuid,
                    'name'           => $variant->name,
                    'cost_price'     => $variant->cost_price,
                    'price'          => $variant->price,
                    'base_price'     => $variant->base_price,
                    'status'         => $variant->status,
                    'stock'          => $variant->stock,
                    'is_backorder'   => $variant->is_backorder,
                    'unit_weight'    => $variant->unit_weight,
                    'previous_price' => $variant->previous_price,
                    'cost_per_item'  => $variant->cost_per_item,
                ]
            ];
        }
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getHasReviewedAttribute(): bool
    {
        if (!$this->product) {
            return false;
        }

        $userId = request()->auth?->id ?? $this->order?->user_id;

        if (!$userId) {
            return false;
        }

        return $this->product->reviews()
            ->where('user_id', $userId)
            ->exists();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    // public function orderVariants()
    // {
    //     return $this->order->variants();
    // }

    public function product()
    {
        return $this->hasOneThrough(
            Product::class,
            ProductVariant::class,
            'id',
            'id',
            'variant_id',
            'product_id'
        );
    }

    public function getProductAttribute()
    {
        // If product snapshot exists, return it as a "fake model"
        if (!empty($this->product_stubs['product'])) {
            return $this->hydrateProductFromStub();
        }

        return [];
    }

    protected function hydrateProductFromStub()
    {
        $product = new Product();
        $product->forceFill($this->product_stubs['product']);
        $product->exists = true;

        if (!empty($this->product_stubs['variant'])) {
            $variant = new ProductVariant();
            $variant->forceFill($this->product_stubs['variant']);
            $variant->exists = true;

            $product->setRelation('variant', $variant);
        }

        return $product;
    }
}
