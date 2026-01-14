<?php

namespace Modules\General\Interfaces;

use App\Base\BaseRepositoryInterface;

interface PostRepositoryInterface extends BaseRepositoryInterface
{
    public function updateLikeDislike($request, string $id);
}
