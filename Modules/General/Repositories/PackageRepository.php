<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\PackageRepositoryInterface;
use Modules\General\Entities\Package;
use App\Base\BaseRepository;

class PackageRepository extends BaseRepository implements PackageRepositoryInterface
{
    public function __construct(Package $model)
    {
        parent::__construct($model);
    }
}
