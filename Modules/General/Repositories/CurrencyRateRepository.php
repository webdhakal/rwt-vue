<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CurrencyRateRepositoryInterface;
use Modules\General\Entities\CurrencyRate;
use App\Base\BaseRepository;

class CurrencyRateRepository extends BaseRepository implements CurrencyRateRepositoryInterface
{
    public function __construct(CurrencyRate $model)
    {
        parent::__construct($model);
    }
}
