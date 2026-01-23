<?php

namespace Modules\Ecommerce\Enums;

enum OrderStatusEnum: string
{
    // case NEW        = 'new';
    // case CONFIRMED    = 'confirmed';
    case PENDING   = 'pending';
    case PROCESSING = 'processing';
    case SHIPPED    = 'shipped';
        // case RETURNED   = 'returned';
    case DELIVERED  = 'delivered';
        // case REFUNDED   = 'refunded';
    case CANCELLED  = 'cancelled';

    public static function afterShip(): array
    {
        return [
            self::DELIVERED->value,
            // self::RETURNED->value,
            // self::REFUNDED->value,
            self::CANCELLED->value,
        ];
    }
}
