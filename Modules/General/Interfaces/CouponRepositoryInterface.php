<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface CouponRepositoryInterface extends BaseRepositoryInterface
{
    public function apply($coupon, $user, $orderId, $discountAmount);
    public function validate($code, $cartTotal, $user = null, $cartItems = []);
    public function remove($orderId);
    public function toggleStatus($coupon);
    public function userCoupons($user);
    public function statistics();
}
