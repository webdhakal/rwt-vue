<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\CampaignRepositoryInterface;
use Modules\Ecommerce\Entities\Campaign;
use App\Base\BaseRepository;

class CampaignRepository extends BaseRepository implements CampaignRepositoryInterface
{
    public function __construct(Campaign $model)
    {
        parent::__construct($model);
    }
}
