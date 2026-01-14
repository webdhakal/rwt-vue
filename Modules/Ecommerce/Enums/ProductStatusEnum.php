<?php

namespace Modules\Ecommerce\Enums;

enum ProductStatusEnum: string
{
    case DRAFT     = 'draft';
    case PUBLISHED = 'published';
}
