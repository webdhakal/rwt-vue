<?php

namespace Modules\Ecommerce\Entities;

use App\Base\BaseModel as Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Modules\General\Entities\Meta;

class Category extends Model
{
    protected $fillable = [
        'name',
        'status',
        'description',
        // 'parent_id',
        'slug',
        'order',
        'is_parent',
        'type'
    ];

    protected $casts = [
        'is_parent' => 'boolean',
        'status'    => 'boolean'
    ];

    protected static $filters = [];
    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = ['parent'];

    protected static array $filterableColumns = [
        'parent.id',
        'parent.slug',
        'parent_id',
        'type'
    ];

    protected static array $columnMappings = [
        'parent.id' => [
            'parent.id'
        ],
        'parent.slug' => [
            'parent.slug'
        ]
    ];

    protected static array $searchableColumns = ['name', 'slug'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->singleFile();
    }

    public function getRootCategoryAttribute()
    {
        $category = $this;

        // Safety limit - prevent infinite loop if data is broken
        $safety = 0;
        $maxDepth = 4;

        while ($category->parent_id !== null && $safety < $maxDepth) {
            $category = $category->parent;
            $safety++;
        }

        return $category;
    }

    public function headParent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id')->where('is_parent', true);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->with('children');
    }

    public function productCategories()
    {
        return $this->belongsToMany(Product::class, 'product_category', 'category_id', 'product_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function meta(): MorphOne
    {
        return $this->morphOne(Meta::class, 'metaable');
    }

    public function getLevelAttribute(): int
    {
        return $this->parent_id ? $this->parent->level + 1 : 1;
    }

    public static function tree($parentId = null)
    {
        return static::where('parent_id', $parentId)
            ->where('is_parent', true)
            ->with(['children' => function ($q) {
                $q->with('children');
            }])
            ->get();
    }

    public static function flattenedTree($categories = null, $prefix = '')
    {
        $categories = $categories ?? static::tree();
        $result = collect();

        foreach ($categories as $category) {
            $result->push([
                'id' => $category->id,
                'name' => $prefix . $category->name,
                'level' => $category->level,
            ]);
            if ($category->children->isNotEmpty()) {
                $result = $result->merge(static::flattenedTree($category->children, $prefix . '-- '));
            }
        }

        return $result;
    }

    public function mapIdWithUuid($category)
    {
        // Assign uuid to id
        $category->id = $category->uuid;

        // Recursively map children (any depth)
        if (!empty($category->children)) {
            $category->children = collect($category->children)
                ->map(fn($child) => self::mapIdWithUuid($child))
                ->values();
        }

        return $category;
    }
}
