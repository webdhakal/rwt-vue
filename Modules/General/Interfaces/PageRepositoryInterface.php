<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface PageRepositoryInterface extends BaseRepositoryInterface
{
    public function findByTemplate(string $template);
}
