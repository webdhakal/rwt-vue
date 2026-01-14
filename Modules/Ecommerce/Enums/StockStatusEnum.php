<?php

namespace Modules\Ecommerce\Enums;

enum StockStatusEnum: string
{
    case IN_STOCK     = 'in_stock';
    case OUT_OF_STOCK = 'out_of_stock';
    case LOW_STOCK    = 'low_stock';
    case BACKORDER    = 'backorder'; // customer has ordered but not available
}
