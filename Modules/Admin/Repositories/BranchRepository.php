<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\BranchRepositoryInterface;
use Modules\Admin\Entities\Branch;
use App\Base\BaseRepository;

class BranchRepository extends BaseRepository implements BranchRepositoryInterface
{
    public function __construct(Branch $model)
    {
        parent::__construct($model);
    }
}
