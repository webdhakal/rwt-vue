<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CurrencyRepositoryInterface;
use Modules\General\Entities\Currency;
use App\Base\BaseRepository;

class CurrencyRepository extends BaseRepository implements CurrencyRepositoryInterface
{
    public function __construct(Currency $model)
    {
        parent::__construct($model);
    }
}
