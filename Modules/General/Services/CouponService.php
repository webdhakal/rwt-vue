<?php

namespace Modules\General\Services;

use Modules\General\Entities\Coupon;
use Modules\General\Entities\CouponUsage;
use Modules\Admin\Entities\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Entities\ProductVariant;

class CouponService
{
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::where('code', strtoupper(trim($code)))->first();
    }

    public function validate(string $code, float $cartTotal, ?User $user = null, array $variants = []): array
    {
        $coupon = $this->findByCode($code);

        if (!$coupon) {
            return ['valid' => false, 'message' => 'Coupon not found.'];
        }

        if (!$coupon->is_active) {
            return ['valid' => false, 'message' => 'This coupon is no longer active.'];
        }

        if ($coupon->starts_at && now()->lt($coupon->starts_at)) {
            return ['valid' => false, 'message' => 'This coupon is not yet active.'];
        }

        if ($coupon->expires_at && now()->gt($coupon->expires_at)) {
            return ['valid' => false, 'message' => 'This coupon has expired.'];
        }

        if ($coupon->usage_limit && $coupon->times_used >= $coupon->usage_limit) {
            return ['valid' => false, 'message' => 'This coupon has reached its usage limit.'];
        }

        if ($coupon->min_order_amount && $cartTotal < $coupon->min_order_amount) {
            return ['valid' => false, 'message' => "Minimum order amount is {$coupon->min_order_amount}."];
        }

        if ($user) {
            if ($coupon->usage_limit_per_user) {
                $userUsages = CouponUsage::where('coupon_id', $coupon->id)
                    ->where('user_id', $user->id)->count();
                if ($userUsages >= $coupon->usage_limit_per_user) {
                    return ['valid' => false, 'message' => 'You have already used this coupon.'];
                }
            }

            if ($coupon->first_order_only && $user->orders()->completed()->exists()) {
                return ['valid' => false, 'message' => 'This coupon is for first orders only.'];
            }
        }

        if (!empty($variants)) {
            $validation = $this->validateCartItems($coupon, $variants);
            if (!$validation['valid']) return $validation;
        }

        $discount = $this->calculateDiscount($coupon, $cartTotal, $variants);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'message' => 'Coupon applied successfully.',
        ];
    }

    protected function validateCartItems(Coupon $coupon, array $variants): array
    {
        $productIds = ProductVariant::whereIn('uuid', $variants)->pluck('product_id')->toArray();
        $categoryIds = DB::table('product_category')->whereIn('product_id', $productIds)->pluck('category_id')->toArray();

        if ($coupon->excluded_products) {
            $excluded = array_intersect($productIds, $coupon->excluded_products);
            if (!empty($excluded)) {
                return ['valid' => false, 'message' => 'Some items in your cart are excluded from this coupon.'];
            }
        }

        if ($coupon->applicable_products) {
            $applicable = array_intersect($productIds, $coupon->applicable_products);
            if (empty($applicable)) {
                return ['valid' => false, 'message' => 'This coupon is not applicable to items in your cart.'];
            }
        }

        if ($coupon->applicable_categories && !empty($categoryIds)) {
            $applicable = array_intersect($categoryIds, $coupon->applicable_categories);
            if (empty($applicable)) {
                return ['valid' => false, 'message' => 'This coupon is not applicable to categories in your cart.'];
            }
        }

        return ['valid' => true];
    }

    public function calculateDiscount(Coupon $coupon, float $cartTotal, array $cartItems = []): float
    {
        $applicableTotal = $this->getApplicableTotal($coupon, $cartTotal, $cartItems);

        $discount = match ($coupon->type) {
            'fixed'         => min($coupon->value, $applicableTotal),
            'percentage'    => ($applicableTotal * $coupon->value) / 100,
            'free_shipping' => 0,
            default         => 0,
        };

        if ($coupon->max_discount_amount && $discount > $coupon->max_discount_amount) {
            $discount = $coupon->max_discount_amount;
        }

        return round($discount, 2);
    }

    protected function getApplicableTotal(Coupon $coupon, float $cartTotal, array $cartItems): float
    {
        if (empty($cartItems) || (!$coupon->applicable_products && !$coupon->applicable_categories)) {
            return $cartTotal;
        }

        return collect($cartItems)->filter(function ($item) use ($coupon) {
            if ($coupon->excluded_products && in_array($item['product_id'], $coupon->excluded_products)) {
                return false;
            }
            if ($coupon->applicable_products && !in_array($item['product_id'], $coupon->applicable_products)) {
                return false;
            }
            if (
                $coupon->applicable_categories && isset($item['category_id'])
                && !in_array($item['category_id'], $coupon->applicable_categories)
            ) {
                return false;
            }
            return true;
        })->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    public function apply(Coupon $coupon, User $user, int $orderId, float $discountAmount): CouponUsage
    {
        return DB::transaction(function () use ($coupon, $user, $orderId, $discountAmount) {
            $coupon->increment('times_used');

            return CouponUsage::create([
                'coupon_id'       => $coupon->id,
                'user_id'         => $user->id,
                'order_id'        => $orderId,
                'discount_amount' => $discountAmount,
            ]);
        });
    }

    public function revert(int $orderId): bool
    {
        $usage = CouponUsage::where('order_id', $orderId)->first();
        if (!$usage) return false;

        return DB::transaction(function () use ($usage) {
            $usage->coupon->decrement('times_used');
            return $usage->delete();
        });
    }

    public function create(array $data): Coupon
    {
        $data['code'] = strtoupper(trim($data['code']));
        return Coupon::create($data);
    }

    public function update(Coupon $coupon, array $data): Coupon
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }
        $coupon->update($data);
        return $coupon->fresh();
    }

    public function delete(Coupon $coupon): bool
    {
        return $coupon->delete();
    }

    public function getActiveCoupons(): Collection
    {
        return Coupon::active()->get();
    }

    public function getUserUsageCount(Coupon $coupon, User $user): int
    {
        return CouponUsage::where('coupon_id', $coupon->id)
            ->where('user_id', $user->id)->count();
    }

    public function generateCode(int $length = 8): string
    {
        do {
            $code = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length));
        } while (Coupon::where('code', $code)->exists());

        return $code;
    }
}
