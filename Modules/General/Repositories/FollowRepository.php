<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\FollowRepositoryInterface;
use Modules\General\Entities\Follow;
use App\Base\BaseRepository;

class FollowRepository extends BaseRepository implements FollowRepositoryInterface
{
    public function __construct(Follow $model)
    {
        parent::__construct($model);
    }
}
