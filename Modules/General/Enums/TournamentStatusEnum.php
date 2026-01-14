<?php

namespace Modules\General\Enums;

enum TournamentStatusEnum: string
{
    case DRAFT     = 'draft';
    case PUBLISHED = 'published';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';
    case ARCHIVED  = 'archived';
    case HOLD      = 'hold';
}
