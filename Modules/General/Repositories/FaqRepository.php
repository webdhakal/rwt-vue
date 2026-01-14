<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\FaqRepositoryInterface;
use Modules\General\Entities\Faq;
use App\Base\BaseRepository;

class FaqRepository extends BaseRepository implements FaqRepositoryInterface
{
    public function __construct(Faq $model)
    {
        parent::__construct($model);
    }
}
