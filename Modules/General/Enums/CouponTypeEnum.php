<?php

namespace Modules\General\Enums;

enum CouponTypeEnum: string
{
    case FIXED         = 'fixed';
    case PERCENTAGE    = 'percentage';
    case FREE_SHIPPING = 'free_shipping';
}
