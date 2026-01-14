<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProductRatingRepositoryInterface;
use Modules\Ecommerce\Entities\ProductRating;
use App\Base\BaseRepository;

class ProductRatingRepository extends BaseRepository implements ProductRatingRepositoryInterface
{
    public function __construct(ProductRating $model)
    {
        parent::__construct($model);
    }
}
