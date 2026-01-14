<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\MenuRepositoryInterface;
use Modules\General\Entities\Menu;
use App\Base\BaseRepository;
use Modules\Ecommerce\Entities\Category;

class MenuRepository extends BaseRepository implements MenuRepositoryInterface
{
    public function __construct(Menu $model)
    {
        parent::__construct($model);
    }

    public function getMenus()
    {
        return Category::inRandomOrder()->limit(5)->select('id', 'name', 'slug')->get();
    }
}
