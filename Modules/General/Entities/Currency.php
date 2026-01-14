<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Currency extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'country_id',
        'code',
        'name',
        'symbol',
        'status'
    ];

    protected $casts = [
        'status' => 'boolean'
    ];

    protected static array $filterableColumns = [
        'name',
        'code',
        'status',
        'created_at'
    ];

    protected static array $columnMappings = [];

    /**
     * Define which columns can be searched
     * Used for general search functionality
     */
    protected static array $searchableColumns = [
        'name',
        'code'
    ];

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'id');
    }
}
