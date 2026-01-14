<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\CountryRepositoryInterface;
use Modules\General\Entities\Country;
use App\Base\BaseRepository;

class CountryRepository extends BaseRepository implements CountryRepositoryInterface
{
    public function __construct(Country $model)
    {
        parent::__construct($model);
    }
}
