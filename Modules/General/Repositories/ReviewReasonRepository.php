<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\ReviewReasonRepositoryInterface;
use Modules\General\Entities\ReviewReason;
use App\Base\BaseRepository;

class ReviewReasonRepository extends BaseRepository implements ReviewReasonRepositoryInterface
{
    public function __construct(ReviewReason $model)
    {
        parent::__construct($model);
    }
}
