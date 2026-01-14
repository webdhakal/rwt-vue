<?php

namespace App\Enums;

enum StatusEnum: int
{
    case CREATED = 1;
    case ORDER_PICK_UP = 2;
    case SENT_FOR_DELIVERY = 3;
    case DELIVERED = 4;
    case RETURNED = 5;
    case HOLD = 6;
    case RESCHEDULE = 7;
    case RETURN_OFFICE = 8;
    case CANCELLED = 9;
}
