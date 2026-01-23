<?php

namespace Modules\Ecommerce\Entities;

use App\Actions\Wallet\DeductWalletBalanceOnOrder;
use App\Base\BaseModel as Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Modules\General\Entities\Address;
use Illuminate\Support\Str;
use Modules\Admin\Entities\Company;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\Ecommerce\Enums\PaymentMethodEnum;
use Modules\Ecommerce\Events\InventoryUpdatedEvent;
use Modules\Ecommerce\Observers\OrderObserver;
use Modules\General\Entities\LoyaltyPoint;
use Modules\General\Entities\LoyaltyTransaction;
use Modules\General\Events\HandleLoyaltyTransactionEvent;
use PDO;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    protected static $hasRelations          = ['orderItems', 'addresses', 'fromAddress'];
    protected static $hasBelongsToRelations = ['site'];

    protected $with = ['orderable', 'orderItems.variant', 'orderItems.product', 'deliverable', 'fromAddress', 'addresses', 'user.sites'];

    protected $fillable = [
        'invoice_number',
        'order_code',
        'orderable_type',
        'orderable_id',
        'tax_amount',
        'sub_total',
        'grand_total',
        'payment_method',
        'payment_status',
        'status',
        'from_cart',
        'user_id',
        // 'currency',
        'shipping_amount',
        'shipping_method',
        'pre_paid',
        'notes',
        'discount_amount',
        'rider_commission',
        'staff_commission',
        'deliverable_type',
        'deliverable_id',
        'delivery_method',
        'dispatch_time',
        'gateway_response',
        'custom_fields'
    ];

    protected $casts = [
        'tax_amount'       => 'double',
        'sub_total'        => 'double',
        'grand_total'      => 'double',
        'discount_amount'  => 'float',
        'created_at'       => 'datetime',
        'updated_at'       => 'datetime',
        'gateway_response' => 'array',
        'custom_fields'    => 'array'
    ];

    protected static array $filterableColumns = ['status', 'delivery_method', 'created_at'];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [
        'order_code',
        'orderable.name',
        'orderable.email',
        'orderable.phone',
        'user.name',
        'user.email',
        'user.phone'
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('delivery_signatures')->singleFile();

        $this->addMediaCollection('delivery_photos')->singleFile();
    }

    protected static function booted()
    {
        parent::booted();

        static::creating(function ($order) {
            $order->generateOrderCode();
            $order->generateInvoiceNumber();
        });

        static::saving(function ($order) {
            // make shipping to 0 if order grand_total is max as limit set for it
            if ($order->grand_total > get_static_option('max_order_total_for_shipping_charge')) {
                $order->shipping_amount = 0;
            }
        });

        static::created(function ($order) {
            // deduct wallet balance on order
            (new DeductWalletBalanceOnOrder())->handle($order);
        });
    }

    protected function generateOrderCode()
    {
        if (!$this->order_code) {
            $prefix = 'ORD';

            $initials = $this->orderUser?->initials;
            $this->order_code = Str::upper(
                $prefix . date('ds') . $this->id . $initials
            );

            if (Order::where('order_code', $this->order_code)->exists()) {
                $this->generateProductCode();
            }
        }
    }

    protected function generateInvoiceNumber()
    {
        if (empty($this->invoice_number)) {
            $prefix = '#INV';

            $this->invoice_number = Str::upper(
                $prefix . date('ds') . $this->id
            );
        }
    }

    public function orderable()
    {
        return $this->morphTo();
    }

    public function deliverable()
    {
        return $this->morphTo();
    }

    public function site()
    {
        return $this->belongsTo(Company::class, 'site_id');
    }

    public function getOrderSiteAttribute()
    {
        return $this?->site ?? $this?->orderUser?->currentSite ?? null;
    }

    public function getOrderUserAttribute()
    {
        return $this->orderable ?? $this->user;
    }

    public function getPaymentMethodAttribute($value)
    {
        return $value === PaymentMethodEnum::STRIPE->value
            ? 'Online'
            : ucfirst($value);
    }

    public function getCustomFieldsAttribute(): array
    {
        $customFields = $this->attributes['custom_fields'] ?? [];

        if (is_string($customFields)) {
            $customFields = json_decode($customFields, true) ?? [];
        }

        // $customFields = array_filter(
        //     $customFields,
        //     fn($value) => !is_bool($value)
        // );

        // Flatten the structure to get dot notation keys
        $flatFields = Arr::dot($customFields);

        // Dynamically find keys that point to integer values (likely user IDs)
        $userKeys = collect($flatFields)
            ->filter(fn($value) => is_int($value) || (is_string($value) && ctype_digit($value)))
            ->keys()
            ->toArray();

        // Extract user IDs
        $userIds = collect($userKeys)
            ->map(fn($key) => (int) $flatFields[$key])
            ->unique()
            ->values();

        // Fetch users by ID
        $users = User::whereIn('id', $userIds)->get()->keyBy('id');

        // Replace matching fields with user info
        foreach ($userKeys as $key) {
            $userId = (int) $flatFields[$key];
            if (isset($users[$userId])) {
                $user = $users[$userId];
                $flatFields[$key] = [
                    'id'   => $user->uuid,
                    'name' => $user->fullname,
                ];
            }
        }

        return Arr::undot($flatFields);
    }

    public function getOrderByAttribute()
    {
        return $this->orderable?->fullname ?? $this->user?->fullname;
    }

    public function getDeliveryProofAttribute()
    {
        return $this->getFirstMediaUrl('delivery_signatures') ?? $this->getFirstMediaUrl('delivery_photos');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function refunds()
    {
        return $this->hasMany(ProductRefund::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function addresses()
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    public function fromAddress()
    {
        return $this->belongsToMany(Address::class, 'order_address', 'order_id', 'address_id');
    }

    public function getOrderAddressesAttribute()
    {
        $pivotAddresses = $this->fromAddress;
        if ($pivotAddresses->isNotEmpty()) {
            return $pivotAddresses;
        }

        return $this->addresses;
    }

    public function getShippingAddressAttribute()
    {
        if ($this->fromAddress->isNotEmpty()) {
            return $this->fromAddress()->shippingAddress()->first();
        }

        return $this->addresses()->shippingAddress()->first();
    }

    public function getBillingAddressAttribute()
    {
        if ($this->fromAddress->isNotEmpty()) {
            return $this->fromAddress()->billingAddress()->first();
        }

        return $this->addresses()->billingAddress()->first();
    }

    public function loyalty()
    {
        return $this->morphMany(LoyaltyTransaction::class, 'loyaltyable');
    }

    public function variants()
    {
        return $this->belongsToMany(ProductVariant::class, 'order_items', 'order_id', 'variant_id');
    }
}
