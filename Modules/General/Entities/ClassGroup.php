<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class ClassGroup extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'scheduled_classes_id',
        'member_id',
        'trainer_id',
    ];

    public $timestamps = false;
}
