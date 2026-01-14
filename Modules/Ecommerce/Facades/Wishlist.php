<?php

namespace Modules\Ecommerce\Facades;

use Illuminate\Support\Facades\Facade;

class Wishlist extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'wishlist';
    }
}
