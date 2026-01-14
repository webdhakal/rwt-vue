<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\CampaignProductRepositoryInterface;
use Modules\Ecommerce\Entities\CampaignProduct;
use App\Base\BaseRepository;

class CampaignProductRepository extends BaseRepository implements CampaignProductRepositoryInterface
{
    public function __construct(CampaignProduct $model)
    {
        parent::__construct($model);
    }
}
