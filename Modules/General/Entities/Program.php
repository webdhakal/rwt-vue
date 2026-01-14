<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Program extends Model
{
    protected $table = 'programs';

    protected static $hasRelations = [];

    protected $fillable = [];
}
