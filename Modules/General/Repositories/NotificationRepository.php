<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\NotificationRepositoryInterface;
use Modules\General\Entities\Notification;
use App\Base\BaseRepository;

class NotificationRepository extends BaseRepository implements NotificationRepositoryInterface
{
    public function __construct(Notification $model)
    {
        parent::__construct($model);
    }
}
