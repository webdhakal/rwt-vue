<?php

namespace App\Base;

use App\Traits\CustomizeFields;
use App\Traits\HasSlugAndUuid;
use App\Traits\PrimaryKeyCast;
use App\Traits\HandleRelations;
use App\Traits\HasFilters;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Auth\Authenticatable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Http\UploadedFile;

class BaseModel extends Model implements AuthenticatableContract, HasMedia
{
    use HasFilters, Authenticatable, HasSlugAndUuid, CustomizeFields, InteractsWithMedia, HandleRelations;

    protected static array $filterableColumns = [];
    protected static array $searchableColumns = [];
    protected static array $columnMappings = [];

    protected $baseCasts = [
        'created_at'    => 'datetime',
        'custom_fields' => 'array',
        'updated_at'    => 'datetime',
    ];

    public function getCasts()
    {
        return array_merge($this->casts, $this->baseCasts);
    }

    public function getAllRelationNames(): array
    {
        $relations = [];

        foreach ((new \ReflectionClass($this))->getMethods() as $method) {
            if ($method->class !== static::class) continue;
            if ($method->getNumberOfParameters() !== 0) continue;

            $return = $method->invoke($this);

            // Make sure $return is a Relation before calling methods
            if ($return instanceof \Illuminate\Database\Eloquent\Relations\Relation) {
                $relations[] = $method->getName();
            }
        }

        return $relations;
    }

    /**
     * Boot the model traits and event listeners.
     */
    protected static function booted()
    {
        static::saved(function (self $model) {
            if (!valid_model($model)) {
                return;
            }

            $request = request();
            if ($request->hasFile('files') || $request->hasFile('avatar') || $request->has('media')) {
                $files = $request->file('files', $request->file('avatar')); // Support both 'files' and 'avatar'
                $mediaInput = $request->input('media', []);
                $model->handleMediaRelation($files, $mediaInput);
            }
        });
    }

    /**
     * Handle media uploads for the model.
     *
     * @param  UploadedFile|array<UploadedFile>|null  $files
     * @param  array  $mediaInput
     * @return void
     */
    protected function handleMediaRelation($files, array $mediaInput): void
    {
        if (!$this->hasMediaLibraryRelation()) {
            return;
        }

        // Get registered collections
        $registeredCollections = $this->getRegisteredMediaCollections()->pluck('name')->toArray();
        if (empty($registeredCollections)) {
            Log::warning("No media collections registered for model " . get_class($this));
            return;
        }

        // Determine the collection name
        $collection = $mediaInput['collection'] ?? $this->getDefaultCollection();

        // Validate collection name
        if (!in_array($collection, $registeredCollections)) {
            Log::warning("Invalid media collection '{$collection}' for model " . get_class($this));
            return;
        }

        // Clear previous media if requested
        if (isset($mediaInput['clear']) && $mediaInput['clear']) {
            $this->clearMediaCollection($collection);
        }

        // Delete requested media
        if (isset($mediaInput['remove']) && $mediaInput['remove']) {
            $this->removeMediaByUuid($mediaInput['remove']);
        }

        try {
            // Handle uploaded files
            if ($files) {
                $files = is_array($files) ? $files : [$files];
                foreach ($files as $file) {
                    if ($file instanceof UploadedFile && $file->isValid()) {
                        $this->addMedia($file)
                            ->usingFileName($file->getClientOriginalName())
                            ->toMediaCollection($collection);
                    }
                }
            }

            // Handle media from URL
            if (isset($mediaInput['url']) && is_string($mediaInput['url']) && filter_var($mediaInput['url'], FILTER_VALIDATE_URL)) {
                $this->addMediaFromUrl($mediaInput['url'])
                    ->toMediaCollection($collection);
            }
        } catch (\Exception $e) {
            Log::error("Failed to handle media for model " . get_class($this) . ": " . $e->getMessage());
        }
    }

    /**
     * Get the default media collection for the model.
     *
     * @return string
     */
    protected function getDefaultCollection(): string
    {
        return $this->getRegisteredMediaCollections()->pluck('name')->first() ?? 'default';
    }

    /**
     * Check if the model has a valid media library relation.
     *
     * @return bool
     */
    protected function hasMediaLibraryRelation(): bool
    {
        return method_exists($this, 'media') &&
            $this->media() instanceof \Illuminate\Database\Eloquent\Relations\MorphMany;
    }

    /**
     * Register media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files'); // Multi-file collection
    }

    public function removeMediaByUuid(string|array $uuids): array
    {
        $uuids = is_array($uuids) ? $uuids : [$uuids];

        $removed = [];
        $notFound = [];

        foreach ($uuids as $uuid) {
            $media = $this->media()->where('uuid', $uuid)->first();

            if ($media) {
                $media->delete(); // Deletes both record and file
                $removed[] = $uuid;
            } else {
                $notFound[] = $uuid;
            }
        }

        return [
            'removed' => $removed,
            'not_found' => $notFound,
        ];
    }
}
