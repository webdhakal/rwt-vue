<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\AttributeRepositoryInterface;
use Modules\Ecommerce\Entities\Attribute;
use App\Base\BaseRepository;

class AttributeRepository extends BaseRepository implements AttributeRepositoryInterface
{
    public function __construct(Attribute $model)
    {
        parent::__construct($model);
    }
}
