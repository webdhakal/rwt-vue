<?php

namespace Modules\General\Enums;

enum LoyaltyPointTypeEnum: string
{
    case LEAGUE     = 'league';
    case TOURNAMENT = 'tournament';
    case FRIENDLY   = 'friendly';
}
