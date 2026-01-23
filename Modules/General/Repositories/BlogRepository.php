<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\BlogRepositoryInterface;
use Modules\General\Entities\Blog;
use App\Base\BaseRepository;

class BlogRepository extends BaseRepository implements BlogRepositoryInterface
{
    public function __construct(Blog $model)
    {
        parent::__construct($model);
    }

    public function findByIdentifier(string $id)
    {
        return $this->model
            ->when(
                isUuid($id),
                fn($q) =>
                $q->where('uuid', $id),
                fn($q) =>
                $q->where('slug', $id)
            )
            ->first();
    }
}
