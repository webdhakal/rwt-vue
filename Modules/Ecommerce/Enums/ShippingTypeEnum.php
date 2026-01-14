<?php

namespace Modules\Ecommerce\Enums;

enum ShippingTypeEnum: string
{
    case FLAT_RATE    = 'flat_rate';
    case LOCAL_PICKUP = 'local_pickup';
}
