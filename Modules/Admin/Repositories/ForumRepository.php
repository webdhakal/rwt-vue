<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\ForumRepositoryInterface;
use Modules\Admin\Entities\Forum;
use App\Base\BaseRepository;

class ForumRepository extends BaseRepository implements ForumRepositoryInterface
{
    public function __construct(Forum $model)
    {
        parent::__construct($model);
    }
}
