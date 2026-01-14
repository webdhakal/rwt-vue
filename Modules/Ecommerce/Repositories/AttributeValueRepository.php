<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\AttributeValueRepositoryInterface;
use Modules\Ecommerce\Entities\AttributeValue;
use App\Base\BaseRepository;

class AttributeValueRepository extends BaseRepository implements AttributeValueRepositoryInterface
{
    public function __construct(AttributeValue $model)
    {
        parent::__construct($model);
    }
}
