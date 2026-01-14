<?php

namespace App\Enums;

enum UserStatusEnum: string
{
    case PENDING   = 'pending';
    case APPROVED  = 'approved';
        // case ACTIVE    = 'active';
        // case INACTIVE  = 'inactive';
    case REJECTED  = 'rejected';
    case SUSPENDED = 'suspended';
}
