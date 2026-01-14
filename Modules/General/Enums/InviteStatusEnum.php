<?php

namespace Modules\General\Enums;

enum InviteStatusEnum: string
{
    case PENDING  = 'pending';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
}
