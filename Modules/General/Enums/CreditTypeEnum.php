<?php

namespace Modules\General\Enums;

enum CreditTypeEnum: string
{
    case WEEKLY    = 'weekly';
    case MONTHLY   = 'monthly';
    case FORTNIGHT = 'fortnight';  // 2 WEEKS
    case ANNUALY   = 'annually';
}
