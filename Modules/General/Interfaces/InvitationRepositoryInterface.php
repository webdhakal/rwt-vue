<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface InvitationRepositoryInterface extends BaseRepositoryInterface
{
    public function findByToken($token);
}
