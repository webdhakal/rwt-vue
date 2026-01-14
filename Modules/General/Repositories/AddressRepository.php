<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\AddressRepositoryInterface;
use Modules\General\Entities\Address;
use App\Base\BaseRepository;

class AddressRepository extends BaseRepository implements AddressRepositoryInterface
{
    public function __construct(Address $model)
    {
        parent::__construct($model);
    }
}
