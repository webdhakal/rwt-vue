<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\Category;

class Post extends Model
{
    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = ['category'];

    protected $fillable = [
        'name',
        'description',
        'user_id',
        'custom_fields',
    ];

    protected $with = ['category', 'user'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reactions()
    {
        return $this->belongsToMany(User::class, PostUser::class, 'post_id', 'user_id')
            ->withPivot('is_like');
    }
}
