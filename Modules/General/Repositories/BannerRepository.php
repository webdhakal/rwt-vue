<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\BannerRepositoryInterface;
use Modules\General\Entities\Banner;
use App\Base\BaseRepository;

class BannerRepository extends BaseRepository implements BannerRepositoryInterface
{
    public function __construct(Banner $model)
    {
        parent::__construct($model);
    }
}
