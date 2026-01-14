<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\LoyaltyPointRepositoryInterface;
use Modules\General\Entities\LoyaltyPoint;
use App\Base\BaseRepository;

class LoyaltyPointRepository extends BaseRepository implements LoyaltyPointRepositoryInterface
{
    public function __construct(LoyaltyPoint $model)
    {
        parent::__construct($model);
    }
}
