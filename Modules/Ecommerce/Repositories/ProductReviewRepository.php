<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\ProductReviewRepositoryInterface;
use Modules\Ecommerce\Entities\ProductReview;
use App\Base\BaseRepository;

class ProductReviewRepository extends BaseRepository implements ProductReviewRepositoryInterface
{
    public function __construct(ProductReview $model)
    {
        parent::__construct($model);
    }
}
