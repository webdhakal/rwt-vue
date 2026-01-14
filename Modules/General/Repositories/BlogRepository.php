<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\BlogRepositoryInterface;
use Modules\General\Entities\Blog;
use App\Base\BaseRepository;

class BlogRepository extends BaseRepository implements BlogRepositoryInterface
{
    public function __construct(Blog $model)
    {
        parent::__construct($model);
    }
}
