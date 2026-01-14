<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ReviewRepositoryInterface;
use Modules\Ecommerce\Entities\Review;
use App\Base\BaseRepository;

class ReviewRepository extends BaseRepository implements ReviewRepositoryInterface
{
    public function __construct(Review $model)
    {
        parent::__construct($model);
    }
}
