<?php

namespace Modules\Ecommerce\Enums;

enum DeliveryMethodEnum: string
{
    case COLLECT_FROM_WAREHOUSE = 'collect_from_warehouse';
    case DELIVER_ASAP           = 'deliver_asap';
    case DELIVER_FUTURE_DATE    = 'deliver_future_date';
}
