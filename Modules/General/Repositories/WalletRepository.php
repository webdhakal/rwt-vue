<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\WalletRepositoryInterface;
use Modules\General\Entities\Wallet;
use App\Base\BaseRepository;

class WalletRepository extends BaseRepository implements WalletRepositoryInterface
{
    public function __construct(Wallet $model)
    {
        parent::__construct($model);
    }
}
