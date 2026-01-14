<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\CategoryRepositoryInterface;
use Modules\Ecommerce\Entities\Category;
use App\Base\BaseRepository;

class CategoryRepository extends BaseRepository implements CategoryRepositoryInterface
{
    public function __construct(Category $model)
    {
        parent::__construct($model);
    }

    public function getChildCategories()
    {
        return $this->model->where('is_parent', 0)->select('uuid as id', 'name', 'slug')->get();
    }

    /**
     * Handle parent-child relationships safely
     */
    public function handleParentId($request, $parent)
    {
        // $parent is the full Category model instance
        $parentId = $parent->id;

        $subCategoryIds = $request->subCategories ?? [];

        // Critical: Prevent self-parenting
        $subCategoryIds = array_filter($subCategoryIds, fn($id) => $id != $parentId);

        // Re-index array after filter
        $subCategoryIds = array_values($subCategoryIds);

        // 1. Assign selected categories as children
        if (!empty($subCategoryIds)) {
            $this->model->whereIn('id', $subCategoryIds)
                ->update(['parent_id' => $parentId]);
        }

        // 2. Remove parent_id from categories that were previously children but no longer selected
        $this->model->where('parent_id', $parentId)
            ->whereNotIn('id', $subCategoryIds)
            ->update(['parent_id' => null]);
    }
}
