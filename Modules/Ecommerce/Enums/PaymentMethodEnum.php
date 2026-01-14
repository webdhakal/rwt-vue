<?php

namespace Modules\Ecommerce\Enums;

enum PaymentMethodEnum: string
{
    case CREDIT = 'credit';
    case STRIPE = 'stripe';
    // case MASTER = 'master';
}
