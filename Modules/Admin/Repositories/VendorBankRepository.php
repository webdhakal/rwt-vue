<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\VendorBankRepositoryInterface;
use Modules\Admin\Entities\VendorBank;
use App\Base\BaseRepository;

class VendorBankRepository extends BaseRepository implements VendorBankRepositoryInterface
{
    public function __construct(VendorBank $model)
    {
        parent::__construct($model);
    }
}
