<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CouponUsageRepositoryInterface;
use Modules\General\Entities\CouponUsage;
use App\Base\BaseRepository;

class CouponUsageRepository extends BaseRepository implements CouponUsageRepositoryInterface
{
    public function __construct(CouponUsage $model)
    {
        parent::__construct($model);
    }
}
