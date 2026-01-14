<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\InvitationRepositoryInterface;
use Modules\General\Entities\Invitation;
use App\Base\BaseRepository;

class InvitationRepository extends BaseRepository implements InvitationRepositoryInterface
{
    public function __construct(Invitation $model)
    {
        parent::__construct($model);
    }

    public function findByToken($token)
    {
        return $this->model->where('token', $token)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->where('status', 'pending')
            ->first();
    }
}
