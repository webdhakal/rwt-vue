<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class PostUser extends Model
{
    protected $uuid = false;

    protected static $hasRelations = [];

    protected $fillable = ['post_id', 'user_id', 'is_like'];
}
