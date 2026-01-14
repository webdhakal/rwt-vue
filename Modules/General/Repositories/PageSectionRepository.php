<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\PageSectionRepositoryInterface;
use Modules\General\Entities\PageSection;
use App\Base\BaseRepository;

class PageSectionRepository extends BaseRepository implements PageSectionRepositoryInterface
{
    public function __construct(PageSection $model)
    {
        parent::__construct($model);
    }
}
