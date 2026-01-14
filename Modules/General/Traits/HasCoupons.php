<?php

namespace Modules\General\Traits;

use Modules\General\Entities\Coupon;
use Modules\General\Entities\CouponUsage;
use Modules\General\Services\CouponService;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasCoupons
{
    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function usedCoupons()
    {
        return $this->hasManyThrough(
            Coupon::class,
            CouponUsage::class,
            'user_id',
            'id',
            'id',
            'coupon_id'
        );
    }

    public function applyCoupon(string $code, float $cartTotal, array $cartItems = []): array
    {
        return app(CouponService::class)->validate($code, $cartTotal, $this, $cartItems);
    }

    public function canUseCoupon(Coupon $coupon): bool
    {
        if (!$coupon->isValid()) return false;

        if ($coupon->usage_limit_per_user) {
            $usageCount = $this->getCouponUsageCount($coupon);
            if ($usageCount >= $coupon->usage_limit_per_user) return false;
        }

        if ($coupon->first_order_only && $this->hasCompletedOrders()) {
            return false;
        }

        return true;
    }

    public function getCouponUsageCount(Coupon $coupon): int
    {
        return $this->couponUsages()->where('coupon_id', $coupon->id)->count();
    }

    public function hasUsedCoupon(Coupon $coupon): bool
    {
        return $this->couponUsages()->where('coupon_id', $coupon->id)->exists();
    }

    public function getTotalSavingsFromCoupons(): float
    {
        return $this->couponUsages()->sum('discount_amount');
    }

    public function getRecentCouponUsages(int $limit = 10)
    {
        return $this->couponUsages()
            ->with('coupon')
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function hasCompletedOrders(): bool
    {
        if (method_exists($this, 'orders')) {
            return $this->orders()->where('status', 'completed')->exists();
        }
        return false;
    }

    public function getAvailableCoupons(float $cartTotal = 0, array $cartItems = [])
    {
        $service = app(CouponService::class);

        return Coupon::active()->get()->filter(function ($coupon) use ($service, $cartTotal, $cartItems) {
            $result = $service->validate($coupon->code, $cartTotal, $this, $cartItems);
            return $result['valid'];
        });
    }

    public function recordCouponUsage(Coupon $coupon, int $orderId, float $discountAmount): CouponUsage
    {
        return app(CouponService::class)->apply($coupon, $this, $orderId, $discountAmount);
    }
}
