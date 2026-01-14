<?php

namespace Modules\Admin\Enums;

enum CompanyStatusEnum: string
{
    case PENDING   = 'pending';
    case APPROVED  = 'approved';
    case ACTIVE    = 'active';
    case INACTIVE  = 'inactive';
    case REJECTED  = 'rejected';
    case SUSPENDED = 'suspended';
}
