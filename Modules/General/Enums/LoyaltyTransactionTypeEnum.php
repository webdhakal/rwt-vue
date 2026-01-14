<?php

namespace Modules\General\Enums;

enum LoyaltyTransactionTypeEnum: string
{
    case EARN   = 'earn';
    case REDEEM = 'redeem';
    case EXPIRE = 'expire';
}
