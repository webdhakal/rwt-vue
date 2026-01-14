<?php

namespace Modules\Admin\Enums;

enum MatchTypeEnum: string
{
    case SCHEDULED = 'scheduled';
    case RUNNING   = 'running';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
}
