<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\PaymentGatewayRepositoryInterface;
use Modules\General\Entities\PaymentGateway;
use App\Base\BaseRepository;

class PaymentGatewayRepository extends BaseRepository implements PaymentGatewayRepositoryInterface
{
    public function __construct(PaymentGateway $model)
    {
        parent::__construct($model);
    }
}
