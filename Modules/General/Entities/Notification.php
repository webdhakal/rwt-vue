<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Notification extends Model
{
    protected $fillable = [
        'notifiable_id',
        'notifiable_type',
        'data',
        'type',
        'read',
    ];

    protected $casts = [
        'read' => 'boolean',
        'data' => 'array',
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    public function notifiable()
    {
        return $this->morphTo();
    }

    public function scopeUnreadCount($query)
    {
        return $query->where('read', 0)->whereHas('notifiable', function ($query) {
            $query->where('id', request()->auth->id);
        })->count();
    }
}
