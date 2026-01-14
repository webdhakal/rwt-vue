<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\RefundRequestRepositoryInterface;
use Modules\Ecommerce\Entities\RefundRequest;
use App\Base\BaseRepository;

class RefundRequestRepository extends BaseRepository implements RefundRequestRepositoryInterface
{
    public function __construct(RefundRequest $model)
    {
        parent::__construct($model);
    }
}
