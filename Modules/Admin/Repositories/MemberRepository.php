<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Interfaces\MemberRepositoryInterface;
use Modules\Admin\Entities\Member;
use App\Base\BaseRepository;

class MemberRepository extends BaseRepository implements MemberRepositoryInterface
{
    public function __construct(Member $model)
    {
        parent::__construct($model);
    }
}
