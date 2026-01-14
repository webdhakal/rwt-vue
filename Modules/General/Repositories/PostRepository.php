<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\PostRepositoryInterface;
use Modules\General\Entities\Post;
use App\Base\BaseRepository;

class PostRepository extends BaseRepository implements PostRepositoryInterface
{
    public function __construct(Post $model)
    {
        parent::__construct($model);
    }

    public function updateLikeDislike($request, string $id)
    {
        $model = $this->model->where('uuid', $id)->first();
        $type  = $request->input('type'); // 'likes' or 'dislikes'
        $isLike = $type === 'likes' ? true : false;

        // Update or create reaction record
        $model->reactions()->sync([
            $request->user_id => ['is_like' => $isLike]
        ], false);

        return $model->refresh();
    }
}
