<?php

namespace App\Enums;

enum MemberTypeEnum: string
{
    case BASIC    = 'basic';
    case PLATINUM = 'platinum';
    case GOLD     = 'gold';
    case SILVER   = 'silver';
}
