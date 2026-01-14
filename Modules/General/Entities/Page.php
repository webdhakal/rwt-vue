<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;

class Page extends Model
{
    protected $uuid = false;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'content',
        'template',
        'featured_image',
        'is_homepage',
        'order',
        'parent_id',
        'published_at'
    ];

    protected static $hasRelations = [];
    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    protected $casts = [
        'is_homepage'  => 'boolean',
        'published_at' => 'datetime',
    ];

    protected $with = ['sections'];

    /**
     * Get the sections for the page.
     */
    public function sections()
    {
        return $this->hasMany(PageSection::class)->orderBy('order');
    }

    /**
     * Get the meta data for the page.
     */
    public function meta()
    {
        return $this->morphOne(Meta::class, 'metaable');
    }

    /**
     * Get the parent page.
     */
    public function parent()
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    /**
     * Get the child pages.
     */
    public function children()
    {
        return $this->hasMany(Page::class, 'parent_id')->orderBy('order');
    }

    /**
     * Scope a query to only include published pages.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Scope a query to only include draft pages.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Get the full URL attribute.
     */
    public function getFullUrlAttribute()
    {
        $segments = collect([$this->slug]);
        $parent = $this->parent;

        while ($parent) {
            $segments->prepend($parent->slug);
            $parent = $parent->parent;
        }

        return '/' . $segments->implode('/');
    }

    /**
     * Get meta value by key.
     */
    public function getMeta($key, $default = null)
    {
        $meta = $this->meta()->where('meta_key', $key)->first();
        return $meta ? $meta->meta_value : $default;
    }

    /**
     * Set meta value by key.
     */
    public function setMeta($key, $value)
    {
        return $this->meta()->updateOrCreate(
            ['meta_key' => $key],
            ['meta_value' => $value]
        );
    }

    /**
     * Check if page is published.
     */
    public function isPublished()
    {
        return $this->status === 'published' &&
            (!$this->published_at || $this->published_at->isPast());
    }
}
