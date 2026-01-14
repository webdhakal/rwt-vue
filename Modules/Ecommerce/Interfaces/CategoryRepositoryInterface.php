<?php

namespace Modules\Ecommerce\Interfaces;

use App\Base\BaseRepositoryInterface;
use Illuminate\Http\Request;
use Modules\Ecommerce\Entities\Category;

interface CategoryRepositoryInterface extends BaseRepositoryInterface
{
    public function getChildCategories();
    public function handleParentId(Request $request, Category $parent);
}
