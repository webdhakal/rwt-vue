<?php

namespace Modules\Ecommerce\Interfaces;

use App\Base\BaseRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;

interface CartRepositoryInterface extends BaseRepositoryInterface
{
    public function store($request, ?array $other = []): Model;

    public function updateItem($request, $uuid);

    public function clear();
}
