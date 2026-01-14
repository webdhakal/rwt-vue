<?php

namespace Modules\Ecommerce\Enums;

enum ProductBadgeEnum: string
{
    case NEW      = 'new';
    case BEST     = 'best';
    case POPULAR  = 'popular';
    case FEATURED = 'featured';
    case SALE     = 'sale';
    case HOT      = 'hot';
}
