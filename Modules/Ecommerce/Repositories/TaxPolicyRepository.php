<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\TaxPolicyRepositoryInterface;
use Modules\Ecommerce\Entities\TaxPolicy;
use App\Base\BaseRepository;

class TaxPolicyRepository extends BaseRepository implements TaxPolicyRepositoryInterface
{
    public function __construct(TaxPolicy $model)
    {
        parent::__construct($model);
    }
}
