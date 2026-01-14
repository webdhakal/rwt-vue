<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\VendorRepositoryInterface;
use App\Base\BaseRepository;
use Modules\Admin\Entities\User;

class VendorRepository extends BaseRepository implements VendorRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }
}
