<?php

namespace Modules\Admin\Enums;

enum CoachLevelEnum: string
{
    case TRAINER = 'trainer';
    case ACADEMY = 'academy';
    case PRO     = 'pro';
}
