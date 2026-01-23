<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface BlogRepositoryInterface extends BaseRepositoryInterface
{
    public function findByIdentifier(string $id);
}
