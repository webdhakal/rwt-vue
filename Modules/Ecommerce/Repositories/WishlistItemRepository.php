<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\WishlistItemRepositoryInterface;
use Modules\Ecommerce\Entities\WishlistItem;
use App\Base\BaseRepository;

class WishlistItemRepository extends BaseRepository implements WishlistItemRepositoryInterface
{
    public function __construct(WishlistItem $model)
    {
        parent::__construct($model);
    }
}
