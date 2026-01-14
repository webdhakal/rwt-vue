<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\SectionRepositoryInterface;
use Modules\General\Entities\Section;
use App\Base\BaseRepository;

class SectionRepository extends BaseRepository implements SectionRepositoryInterface
{
    public function __construct(Section $model)
    {
        parent::__construct($model);
    }
}
