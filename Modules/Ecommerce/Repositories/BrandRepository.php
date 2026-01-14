<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\BrandRepositoryInterface;
use Modules\Ecommerce\Entities\Brand;
use App\Base\BaseRepository;

class BrandRepository extends BaseRepository implements BrandRepositoryInterface
{
    public function __construct(Brand $model)
    {
        parent::__construct($model);
    }

    public function getBrands()
    {
        return $this->model->whereStatus(1)->get()->map(function ($brand) {
            return [
                'id'   => $brand->uuid,
                'name' => $brand->name,
            ];
        });
    }
}
