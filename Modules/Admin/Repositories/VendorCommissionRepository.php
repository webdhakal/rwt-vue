<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\VendorCommissionRepositoryInterface;
use Modules\Admin\Entities\VendorCommission;
use App\Base\BaseRepository;

class VendorCommissionRepository extends BaseRepository implements VendorCommissionRepositoryInterface
{
    public function __construct(VendorCommission $model)
    {
        parent::__construct($model);
    }
}
