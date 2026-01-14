<?php

namespace Modules\General\Enums;

enum StatusStringEnum: string
{
    case PENDING  = 'pending';
    case ACCEPTED = 'accepted';
    case DECLINED = 'declined';
    case EXPIRED  = 'expired';
}
