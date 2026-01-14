<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\TransactionRepositoryInterface;
use Modules\General\Entities\Transaction;
use App\Base\BaseRepository;

class TransactionRepository extends BaseRepository implements TransactionRepositoryInterface
{
    public function __construct(Transaction $model)
    {
        parent::__construct($model);
    }
}
