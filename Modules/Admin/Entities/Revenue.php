<?php

namespace Modules\Admin\Entities;

use App\Base\BaseModel as Model;

class Revenue extends Model
{
    protected static $hasRelations = [];

    protected $fillable = [
        'user_id',
        'amount',
        'revenue_date',
        'description',
        'source',
        'status',
        'payment_method',
        'payment_status',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'revenue_date' => 'date',
        'status'       => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
