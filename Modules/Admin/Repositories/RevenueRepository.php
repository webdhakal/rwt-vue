<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\RevenueRepositoryInterface;
use Modules\Admin\Entities\Revenue;
use App\Base\BaseRepository;

class RevenueRepository extends BaseRepository implements RevenueRepositoryInterface
{
    public function __construct(Revenue $model)
    {
        parent::__construct($model);
    }
}
