<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\UserRepositoryInterface;
use Modules\Admin\Entities\User;
use App\Base\BaseRepository;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    public function __construct(User $model)
    {
        parent::__construct($model);
    }
}
