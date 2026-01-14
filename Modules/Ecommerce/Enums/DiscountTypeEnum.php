<?php

namespace Modules\Ecommerce\Enums;

enum DiscountTypeEnum: string
{
    case FIXED      = 'fixed';
    case PERCENTAGE = 'percentage';
}
