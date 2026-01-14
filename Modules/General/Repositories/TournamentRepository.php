<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\TournamentRepositoryInterface;
use Modules\General\Entities\Tournament;
use App\Base\BaseRepository;

class TournamentRepository extends BaseRepository implements TournamentRepositoryInterface
{
    public function __construct(Tournament $model)
    {
        parent::__construct($model);
    }
}
