<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\OrderRepositoryInterface;
use Modules\Ecommerce\Entities\Order;
use App\Base\BaseRepository;

class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(Order $model)
    {
        parent::__construct($model);
    }

    public function findByOrderCode($orderCode)
    {
        return $this->model->where('order_code', $orderCode)->get();
    }

    public function findByUserEmail($email)
    {
        return $this->model
            ->whereHas('orderable', function ($query) use ($email) {
                $query->where('email', $email);
            })
            ->get();
    }
}
