<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\UserCurrencyRepositoryInterface;
use Modules\General\Entities\UserCurrency;
use App\Base\BaseRepository;

class UserCurrencyRepository extends BaseRepository implements UserCurrencyRepositoryInterface
{
    public function __construct(UserCurrency $model)
    {
        parent::__construct($model);
    }
}
