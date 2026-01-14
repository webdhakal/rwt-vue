<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\InviteRepositoryInterface;
use Modules\General\Entities\Invite;
use App\Base\BaseRepository;

class InviteRepository extends BaseRepository implements InviteRepositoryInterface
{
    public function __construct(Invite $model)
    {
        parent::__construct($model);
    }

    public function findByToken($token)
    {
        return $this->model->where('token', $token)
            ->where('expires_at', '>=', now())
            ->where('status', 'pending')
            ->first();
    }
}
