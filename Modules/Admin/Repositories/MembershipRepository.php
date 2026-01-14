<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\MembershipRepositoryInterface;
use Modules\Admin\Entities\Membership;
use App\Base\BaseRepository;

class MembershipRepository extends BaseRepository implements MembershipRepositoryInterface
{
    public function __construct(Membership $model)
    {
        parent::__construct($model);
    }
}
