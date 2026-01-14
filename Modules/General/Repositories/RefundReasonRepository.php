<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\RefundReasonRepositoryInterface;
use Modules\General\Entities\RefundReason;
use App\Base\BaseRepository;

class RefundReasonRepository extends BaseRepository implements RefundReasonRepositoryInterface
{
    public function __construct(RefundReason $model)
    {
        parent::__construct($model);
    }
}
