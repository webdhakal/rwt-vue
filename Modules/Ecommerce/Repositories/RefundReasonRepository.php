<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\RefundReasonRepositoryInterface;
use Modules\Ecommerce\Entities\RefundReason;
use App\Base\BaseRepository;

class RefundReasonRepository extends BaseRepository implements RefundReasonRepositoryInterface
{
    public function __construct(RefundReason $model)
    {
        parent::__construct($model);
    }
}
