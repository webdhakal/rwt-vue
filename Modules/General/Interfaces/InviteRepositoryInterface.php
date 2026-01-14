<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface InviteRepositoryInterface extends BaseRepositoryInterface
{
    public function findByToken($token);
}
