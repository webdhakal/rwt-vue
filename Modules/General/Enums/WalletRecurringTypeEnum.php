<?php

namespace Modules\General\Enums;

enum WalletRecurringTypeEnum: string
{
    case WEEKLY    = 'weekly';
    case MONTHLY   = 'monthly';
    case FORTNIGHT = 'fortnight';  // 2 WEEKS
    case ANNUALY   = 'annually';
}
