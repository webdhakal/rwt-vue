<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\CompanyRepositoryInterface;
use Modules\Admin\Entities\Company;
use App\Base\BaseRepository;

class CompanyRepository extends BaseRepository implements CompanyRepositoryInterface
{
    public function __construct(Company $model)
    {
        parent::__construct($model);
    }
}
