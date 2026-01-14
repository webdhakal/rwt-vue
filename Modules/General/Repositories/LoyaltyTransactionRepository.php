<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\LoyaltyTransactionRepositoryInterface;
use Modules\General\Entities\LoyaltyTransaction;
use App\Base\BaseRepository;

class LoyaltyTransactionRepository extends BaseRepository implements LoyaltyTransactionRepositoryInterface
{
    public function __construct(LoyaltyTransaction $model)
    {
        parent::__construct($model);
    }
}
