<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\TagRepositoryInterface;
use Modules\Ecommerce\Entities\Tag;
use App\Base\BaseRepository;

class TagRepository extends BaseRepository implements TagRepositoryInterface
{
    public function __construct(Tag $model)
    {
        parent::__construct($model);
    }
}
