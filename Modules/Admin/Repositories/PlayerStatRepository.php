<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\PlayerStatRepositoryInterface;
use Modules\Admin\Entities\PlayerStat;
use App\Base\BaseRepository;

class PlayerStatRepository extends BaseRepository implements PlayerStatRepositoryInterface
{
    public function __construct(PlayerStat $model)
    {
        parent::__construct($model);
    }
}
