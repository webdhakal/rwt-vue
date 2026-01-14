<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\SiteSettingRepositoryInterface;
use Modules\General\Entities\SiteSetting;
use App\Base\BaseRepository;

class SiteSettingRepository extends BaseRepository implements SiteSettingRepositoryInterface
{
    public function __construct(SiteSetting $model)
    {
        parent::__construct($model);
    }
}
