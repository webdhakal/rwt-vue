<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\BadgeRepositoryInterface;
use Modules\Ecommerce\Entities\Badge;
use App\Base\BaseRepository;

class BadgeRepository extends BaseRepository implements BadgeRepositoryInterface
{
    public function __construct(Badge $model)
    {
        parent::__construct($model);
    }
}
