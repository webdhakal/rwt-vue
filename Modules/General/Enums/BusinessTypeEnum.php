<?php

namespace Modules\General\Enums;

enum BusinessTypeEnum: string
{
    case LLC                 = 'llc';
    case PARTNERSHIP         = 'partnership';
    case CORPORATION         = 'corporation';
    case SOLE_PROPRIETORSHIP = 'sole_proprietorship';
    case NONPROFIT           = 'non_profit';
}
