<?php

namespace Modules\Ecommerce\Enums;

enum BadgeTypeEnum: string
{
    case SALES          = 'sales';
    case ARRIVAL        = 'arrival';
    case EXCLUSIVE      = 'exclusive';
    case SUSTAINABILITY = 'sustainability';
    case RATING         = 'rating';
}
