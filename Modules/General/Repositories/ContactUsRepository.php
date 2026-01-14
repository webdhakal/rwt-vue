<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\ContactUsRepositoryInterface;
use Modules\General\Entities\ContactUs;
use App\Base\BaseRepository;

class ContactUsRepository extends BaseRepository implements ContactUsRepositoryInterface
{
    public function __construct(ContactUs $model)
    {
        parent::__construct($model);
    }
}
