<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\WishlistRepositoryInterface;
use Modules\Ecommerce\Entities\Wishlist;
use App\Base\BaseRepository;

class WishlistRepository extends BaseRepository implements WishlistRepositoryInterface
{
    public function __construct(Wishlist $model)
    {
        parent::__construct($model);
    }
}
