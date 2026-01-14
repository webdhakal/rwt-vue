<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\LeaderboardRepositoryInterface;
use Modules\General\Entities\Leaderboard;
use App\Base\BaseRepository;

class LeaderboardRepository extends BaseRepository implements LeaderboardRepositoryInterface
{
    public function __construct(Leaderboard $model)
    {
        parent::__construct($model);
    }
}
