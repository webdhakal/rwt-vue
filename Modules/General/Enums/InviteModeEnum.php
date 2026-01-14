<?php

namespace Modules\General\Enums;

enum InviteModeEnum: string
{
    case INDIVIDUAL = 'individual';
    case TEAM       = 'team';
    case LEAGUE     = 'league';
}
