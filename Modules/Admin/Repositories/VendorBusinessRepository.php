<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\VendorBusinessRepositoryInterface;
use Modules\Admin\Entities\VendorBusiness;
use App\Base\BaseRepository;

class VendorBusinessRepository extends BaseRepository implements VendorBusinessRepositoryInterface
{
    public function __construct(VendorBusiness $model)
    {
        parent::__construct($model);
    }
}
