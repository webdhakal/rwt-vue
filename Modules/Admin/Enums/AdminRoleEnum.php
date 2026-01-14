<?php

namespace Modules\Admin\Enums;

enum AdminRoleEnum: string
{
    case SUPERADMIN = 'superadmin';
    case ADMIN      = 'admin';
    case MODERATOR  = 'moderator';
}
