<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\ProgramsRepositoryInterface;
use Modules\General\Entities\Programs;
use App\Base\BaseRepository;

class ProgramsRepository extends BaseRepository implements ProgramsRepositoryInterface
{
    public function __construct(Programs $model)
    {
        parent::__construct($model);
    }
}
