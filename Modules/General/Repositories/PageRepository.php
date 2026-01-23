<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\PageRepositoryInterface;
use Modules\General\Entities\Page;
use App\Base\BaseRepository;

class PageRepository extends BaseRepository implements PageRepositoryInterface
{
    public function __construct(Page $model)
    {
        parent::__construct($model);
    }

    public function findByTemplate($id = 'default')
    {
        return $this->model->where('template', $id)
            ->orWhere('slug', $id)
            ->get();
    }
}
