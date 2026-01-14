<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\CommunityRepositoryInterface;
use Modules\Admin\Entities\Community;
use App\Base\BaseRepository;

class CommunityRepository extends BaseRepository implements CommunityRepositoryInterface
{
    public function __construct(Community $model)
    {
        parent::__construct($model);
    }
}
