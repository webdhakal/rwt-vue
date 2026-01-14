<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\AdminRepositoryInterface;
use Modules\Admin\Entities\Admin;
use App\Base\BaseRepository;

class AdminRepository extends BaseRepository implements AdminRepositoryInterface
{
    public function __construct(Admin $model)
    {
        parent::__construct($model);
    }
}
