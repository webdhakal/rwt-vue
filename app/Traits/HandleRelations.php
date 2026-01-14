<?php

namespace App\Traits;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{
    Relation,
    BelongsTo,
    BelongsToMany,
    HasOne,
    HasMany,
    MorphOne,
    MorphMany,
    MorphToMany
};
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Admin\Entities\User;

trait HandleRelations
{
    use ResolveUuid;

    /**
     * Relations configuration
     */
    protected static $hasRelations = [];
    protected static $hasBelongsToRelations = [];

    /**
     * Boot the trait and register model events
     */
    protected static function bootHandleRelations(): void
    {
        static::saving(function ($model) {
            if (!valid_model($model)) {
                return;
            }

            try {
                DB::beginTransaction();
                static::processBeforeSave($model);
            } catch (Exception $e) {
                DB::rollBack();
                static::handleException('saving', $model, $e);
                throw $e;
            }
        });

        static::saved(function ($model) {
            if (!valid_model($model)) {
                return;
            }

            try {
                static::processAfterSave($model);
                DB::commit();
            } catch (Exception $e) {
                DB::rollBack();
                static::handleException('saved', $model, $e);
                throw $e;
            }
        });

        static::deleting(function ($model) {
            if (!valid_model($model)) {
                return;
            }

            try {
                static::processBeforeDelete($model);
            } catch (Exception $e) {
                static::handleException('deleting', $model, $e);
                throw $e;
            }
        });

        static::retrieved(function ($model) {
            if (!valid_model($model)) {
                return;
            }

            if (!app()->runningInConsole()) {
                static::processRetrieved($model);
            }
        });
    }

    /**
     * Get normalized relation data from request
     */
    protected static function getRelationData(): array
    {
        $requestRelationData = request()->input('relation');

        if (empty($requestRelationData) || !is_array($requestRelationData)) {
            return [];
        }

        // Filter variants if has_variant is false
        // if (!request()->boolean('has_variant')) {
        //     $requestRelationData = Arr::except($requestRelationData, 'variants');
        // }

        // Normalize keys to camelCase
        return collect($requestRelationData)
            ->mapWithKeys(fn($value, $key) => [Str::camel($key) => $value])
            ->toArray();
    }

    /**
     * Process operations before saving
     */
    protected static function processBeforeSave($model): void
    {
        $relationData = static::getRelationData();

        // Handle JSON fields
        static::handleJsonFields($model);

        // Handle BelongsTo relations (must be done before save)
        if (!empty($relationData)) {
            static::processBelongsToRelations($model, $relationData);
        }
    }

    /**
     * Process operations after saving
     */
    protected static function processAfterSave($model): void
    {
        $relationData = static::getRelationData();

        if (empty($relationData)) {
            return;
        }

        // Handle other relations (HasOne, HasMany, BelongsToMany, etc.)
        static::processHasRelations($model, $relationData);
    }

    /**
     * Process operations before deleting
     */
    protected static function processBeforeDelete($model): void
    {
        foreach (static::$hasRelations as $relation => $type) {
            if (!static::isValidRelationMethod($model, $relation)) {
                continue;
            }

            try {
                static::cleanupRelation($model, $relation, $type);
            } catch (Exception $e) {
                static::logRelationError($relation, $model, $e);
                static::exceptionResponse("Failed to cleanup relation '{$relation}': {$e->getMessage()}", 422);
            }
        }
    }

    /**
     * Process retrieved model
     */
    protected static function processRetrieved($model): void
    {
        $currentModelClass = getCurrentModelClass();

        if (class_exists($currentModelClass) && get_class($model) === $currentModelClass) {
            static::autoLoadRelations($model);
        }
    }

    /**
     * Handle JSON fields (custom_fields, etc.)
     */
    protected static function handleJsonFields($model): void
    {
        $jsonCasts = collect($model->getCasts())
            ->filter(
                fn($cast, $column) =>
                in_array($cast, ['array', 'json']) && $column === 'custom_fields'
            );

        if ($jsonCasts->isEmpty()) {
            return;
        }

        try {
            static::processCustomFields($model);
        } catch (Exception $e) {
            static::exceptionResponse("Failed to process custom fields: {$e->getMessage()}", 422);
        }
    }

    /**
     * Process custom fields
     */
    protected static function processCustomFields($model): void
    {
        $fieldName = 'custom_fields';

        if (empty($model->{$fieldName})) {
            return;
        }

        $removeKeys = request()->input('remove_keys', []);
        $existingData = $model->getOriginal($fieldName) ?? [];

        // Remove specified keys
        if (is_array($removeKeys) && !empty($removeKeys)) {
            foreach ($removeKeys as $key) {
                unset($existingData[$key]);
            }
        }

        $fillable = $model->getFillable();
        $attributes = $model->getDirty();

        foreach ($attributes as $key => $value) {
            if ($key !== $fieldName || !in_array($key, $fillable)) {
                continue;
            }

            if (!isset($model->casts[$key]) || !in_array($model->casts[$key], ['array', 'json'])) {
                continue;
            }

            $newData = is_array($value) ? $value : json_decode($value, true);

            if (!is_array($newData)) {
                static::exceptionResponse("Invalid JSON data for field '{$fieldName}'", 422);
            }

            // Resolve UUIDs in custom fields
            $newData = static::resolveUuidsInCustomFields($newData);

            // Merge and set
            $merged = array_merge($existingData, $newData);
            $model->setAttribute($fieldName, $merged);
        }
    }

    /**
     * Process BelongsTo relations
     */
    protected static function processBelongsToRelations($model, array $relationData): void
    {
        foreach (static::$hasBelongsToRelations as $relation) {
            if (!static::isValidRelationMethod($model, $relation)) {
                continue;
            }

            if (!array_key_exists($relation, $relationData)) {
                continue;
            }

            try {
                static::handleBelongsToRelation($model, $relation, $relationData[$relation]);
            } catch (Exception $e) {
                static::logRelationError($relation, $model, $e);
                static::exceptionResponse("Failed to process BelongsTo relation '{$relation}': {$e->getMessage()}", 422);
            }
        }
    }

    /**
     * Handle single BelongsTo relation
     */
    protected static function handleBelongsToRelation($model, string $relation, $uuid): void
    {
        $relationInstance = $model->$relation();

        if (!($relationInstance instanceof BelongsTo)) {
            static::exceptionResponse("Relation '{$relation}' is not a BelongsTo relation", 422);
        }

        if (empty($uuid)) {
            $relationInstance->dissociate();
            return;
        }

        $relatedModel = $relationInstance->getRelated();
        $associateModel = $relatedModel::where('uuid', $uuid)->first();

        if (!$associateModel) {
            static::exceptionResponse("Related model not found for relation '{$relation}' with UUID: {$uuid}", 422);
        }

        $relationInstance->associate($associateModel);
    }

    /**
     * Process Has relations (HasOne, HasMany, BelongsToMany, etc.)
     */
    protected static function processHasRelations($model, array $relationData): void
    {
        foreach (static::$hasRelations as $index => $relation) {
            if (!static::isValidRelationMethod($model, $relation)) {
                continue;
            }

            if (!array_key_exists($relation, $relationData)) {
                continue;
            }

            try {
                static::handleRelation($model, $relation, $relationData[$relation]);
            } catch (Exception $e) {
                static::logRelationError($relation, $model, $e);
                static::exceptionResponse("Failed to process relation '{$relation}': {$e->getMessage()}", 422);
            }
        }
    }

    /**
     * Handle individual relation based on type
     */
    protected static function handleRelation($model, string $relation, $data): void
    {
        $relationInstance = $model->$relation();

        if (!($relationInstance instanceof Relation)) {
            static::exceptionResponse("'{$relation}' is not a valid relation", 422);
        }

        // Transform location keys if needed
        if (is_array($data)) {
            $data = static::transformLocationKeys($data);
        }

        match (true) {
            $relationInstance instanceof HasOne,
            $relationInstance instanceof MorphOne => static::handleHasOneRelation($model, $relation, $relationInstance, $data),

            $relationInstance instanceof HasMany,
            $relationInstance instanceof MorphMany => static::handleHasManyRelation($model, $relation, $relationInstance, $data),

            $relationInstance instanceof BelongsToMany,
            $relationInstance instanceof MorphToMany => static::handleBelongsToManyRelation($model, $relation, $relationInstance, $data),

            default => static::exceptionResponse("Unsupported relation type for '{$relation}'", 422)
        };
    }

    /**
     * Handle HasOne/MorphOne relation
     */
    protected static function handleHasOneRelation($model, string $relation, $relationInstance, $data): void
    {
        if (!is_array($data)) {
            static::exceptionResponse("HasOne relation '{$relation}' expects array data", 422);
        }

        [$mediaFiles, $mediaOperation, $mediaCollection, $cleanData] = static::extractMediaData($data);

        try {
            if ($model->$relation) {
                $model->$relation->update($cleanData);
                $modelInstance = $model->$relation;
            } else {
                $modelInstance = $relationInstance->create($cleanData);
            }

            static::handleMediaOperations($modelInstance, $mediaFiles, $mediaOperation, $mediaCollection);
        } catch (Exception $e) {
            static::exceptionResponse("Failed to handle HasOne relation '{$relation}': {$e->getMessage()}", 422);
        }
    }

    /**
     * Handle HasMany/MorphMany relation
     */
    protected static function handleHasManyRelation($model, string $relation, $relationInstance, $data): void
    {
        if (!is_array($data)) {
            static::exceptionResponse("HasMany relation '{$relation}' expects array data", 422);
        }

        // Ensure array is a list
        if (!array_is_list($data)) {
            $data = [$data];
        }

        // dd($data);
        // Filter out empty items
        $data = array_filter($data, fn($item) => is_array($item) && !empty($item));

        $processedIds = [];

        foreach ($data as $index => $itemData) {
            try {
                $modelInstance = static::createOrUpdateRelatedModel($model, $relation, $itemData);

                if ($modelInstance) {
                    $processedIds[] = $modelInstance->uuid;

                    [$mediaFiles, $mediaOperation, $mediaCollection] = static::extractMediaData($itemData);
                    static::handleMediaOperations($modelInstance, $mediaFiles, $mediaOperation, $mediaCollection);
                }
            } catch (Exception $e) {
                static::exceptionResponse("Failed to process HasMany relation '{$relation}' at index {$index}: {$e->getMessage()}", 422);
            }
        }

        // Cleanup orphaned records
        static::cleanupOrphanedRecords($model, $relation, $processedIds);
    }

    /**
     * Handle BelongsToMany/MorphToMany relation
     */
    protected static function handleBelongsToManyRelation($model, string $relation, $relationInstance, $data): void
    {
        if (!is_array($data)) {
            static::exceptionResponse("BelongsToMany relation '{$relation}' expects array data", 422);
        }

        try {
            $relatedModel = $relationInstance->getRelated();

            // Check if data contains pivot information
            $hasPivotData = collect($data)->contains(fn($item) => is_array($item) && isset($item['id']));

            if ($hasPivotData) {
                $syncData = static::preparePivotData($data, $relatedModel);
                $relationInstance->sync($syncData);
            } else {
                // Simple UUID array
                $relatedIds = $relatedModel::whereIn('uuid', $data)->pluck('id')->toArray();

                if (empty($relatedIds)) {
                    static::exceptionResponse("No valid related models found for relation '{$relation}'", 422);
                }

                $relationInstance->sync($relatedIds);
            }
        } catch (Exception $e) {
            static::exceptionResponse("Failed to sync BelongsToMany relation '{$relation}': {$e->getMessage()}", 422);
        }
    }

    /**
     * Create or update related model
     */
    protected static function createOrUpdateRelatedModel($model, string $relation, array $data)
    {
        $uuid = $data['id'] ?? null;
        unset($data['id']);

        // Resolve UUIDs to IDs
        $data = static::resolveUuidsToIds($data);

        // Get relation model and filter fillable attributes
        $relationModel = $model->$relation()->getModel();
        $data = Arr::only($data, $relationModel->getFillable());

        // Remove null values to allow database defaults
        $data = array_filter($data, fn($value) => $value !== null);

        if ($uuid) {
            $modelInstance = $relationModel->where('uuid', $uuid)->first();

            if ($modelInstance) {
                $modelInstance->update($data);
                return $modelInstance;
            }

            static::exceptionResponse("Related model not found with UUID: {$uuid}", 422);
        }

        return $model->$relation()->create($data);
    }

    /**
     * Cleanup orphaned records
     */
    protected static function cleanupOrphanedRecords($model, string $relation, array $processedIds): void
    {
        if (!$model->canMultipleRecordInstance($relation)) {
            return;
        }

        // Skip cleanup for specific scenarios
        if (static::shouldSkipCleanup($model)) {
            return;
        }

        if (!empty($processedIds)) {
            $model->$relation()->whereNotIn('uuid', $processedIds)->delete();
        }
    }

    /**
     * Check if cleanup should be skipped
     */
    protected static function shouldSkipCleanup($model): bool
    {
        $skipClasses = [
            'Modules\Ecommerce\Entities\ProductVariant',
            'Modules\Admin\Entities\VendorBank',
        ];

        foreach ($skipClasses as $class) {
            if (class_exists($class) && $model instanceof $class && !request()->isMethod('POST')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Prepare pivot data for BelongsToMany
     */
    protected static function preparePivotData(array $data, $relatedModel): array
    {
        return collect($data)
            ->map(function ($item) use ($relatedModel) {
                if (!is_array($item) || !isset($item['id'])) {
                    return null;
                }

                $uuid = $item['id'];
                $id = $relatedModel::where('uuid', $uuid)->value('id');

                if (!$id) {
                    static::exceptionResponse("Related model not found with UUID: {$uuid}", 422);
                }

                $pivotData = collect($item)
                    ->except('id')
                    ->map(fn($value) => is_array($value) ? json_encode($value) : $value);

                return [$id => $pivotData->toArray()];
            })
            ->filter()
            ->collapse()
            ->toArray();
    }

    /**
     * Transform location keys
     */
    protected static function transformLocationKeys($data)
    {
        if (!is_array($data)) {
            return $data;
        }

        $locationKeys = ['country', 'state', 'city'];

        foreach ($locationKeys as $key) {
            if (array_key_exists($key, $data)) {
                $data["{$key}_id"] = $data[$key];
                unset($data[$key]);
            }
        }

        return $data;
    }

    /**
     * Extract media data from relation data
     */
    protected static function extractMediaData(array $data): array
    {
        $mediaFiles = $data['files'] ?? null;
        $mediaOperation = $data['media'] ?? null;
        $mediaCollection = $data['collection'] ?? 'default';

        unset($data['files'], $data['media'], $data['collection']);

        return [$mediaFiles, $mediaOperation, $mediaCollection, $data];
    }

    /**
     * Handle media operations
     */
    protected static function handleMediaOperations($modelInstance, $mediaFiles, ?string $mediaOperation, string $mediaCollection): void
    {
        if (!method_exists($modelInstance, 'addMedia')) {
            return;
        }

        try {
            if ($mediaOperation === 'clear') {
                $modelInstance->clearMediaCollection($mediaCollection);
                return;
            }

            if (!empty($mediaFiles)) {
                $mediaFiles = is_array($mediaFiles) ? $mediaFiles : [$mediaFiles];

                if ($mediaOperation === 'replace') {
                    $modelInstance->clearMediaCollection($mediaCollection);
                }

                foreach ($mediaFiles as $file) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $modelInstance->addMedia($file)->toMediaCollection($mediaCollection);
                    }
                }
            }
        } catch (Exception $e) {
            static::exceptionResponse("Failed to handle media operations: {$e->getMessage()}", 422);
        }
    }

    /**
     * Cleanup relation on delete
     */
    protected static function cleanupRelation($model, string $relation, string $type): void
    {
        $relationInstance = $model->$relation();

        switch ($type) {
            case 'hasOne':
            case 'morphOne':
                $model->$relation?->delete();
                break;

            case 'hasMany':
            case 'morphMany':
                $relationInstance->delete();
                break;

            case 'belongsToMany':
            case 'morphToMany':
                $relationInstance->detach();
                break;
        }
    }

    /**
     * Auto-load relations based on request
     */
    protected static function autoLoadRelations($model): void
    {
        $relationsToLoad = [];

        // Load from 'relation' input
        if ($relationInput = request()->input('relation')) {
            $relationsToLoad = static::getValidRelationsFromInput($model, $relationInput);
        }

        // Load from 'with' query parameter
        if ($withQuery = request()->query('with')) {
            $queryRelations = static::getValidRelationsFromQuery($model, $withQuery);
            $relationsToLoad = array_merge($relationsToLoad, $queryRelations);
        }

        if (!empty($relationsToLoad)) {
            $model->load(array_unique($relationsToLoad));
        }
    }

    /**
     * Get valid relations from input
     */
    protected static function getValidRelationsFromInput($model, $relations): array
    {
        $relationKeys = array_keys(is_array($relations) ? $relations : []);
        $camelCaseKeys = array_map(fn($key) => Str::camel($key), $relationKeys);

        return array_filter($camelCaseKeys, fn($relation) => static::isValidRelationMethod($model, $relation));
    }

    /**
     * Get valid relations from query
     */
    protected static function getValidRelationsFromQuery($model, $rawRelations): array
    {
        $relationsList = is_string($rawRelations)
            ? explode(',', $rawRelations)
            : (is_array($rawRelations) ? array_values($rawRelations) : []);

        $validRelations = [];

        foreach ($relationsList as $relationPath) {
            if (static::isValidNestedRelation($model, $relationPath)) {
                $parts = array_map(fn($part) => Str::camel($part), explode('.', $relationPath));
                $validRelations[] = implode('.', $parts);
            }
        }

        return $validRelations;
    }

    /**
     * Check if nested relation path is valid
     */
    protected static function isValidNestedRelation($model, string $relationPath): bool
    {
        $segments = explode('.', $relationPath);

        foreach ($segments as $segment) {
            $camelSegment = Str::camel($segment);

            if (!static::isValidRelationMethod($model, $camelSegment)) {
                return false;
            }

            $relation = $model->$camelSegment();

            if (!($relation instanceof Relation)) {
                return false;
            }

            $model = $relation->getRelated();
        }

        return true;
    }

    /**
     * Check if relation method exists and is valid
     */
    protected static function isValidRelationMethod($model, string $relation)
    {
        if (!method_exists($model, $relation)) {
            return false;
        }

        try {
            $relationInstance = $model->$relation();
            return $relationInstance instanceof Relation;
        } catch (Exception $e) {
            static::exceptionResponse("Failed to check relation method: {$e->getMessage()}", 422);
        }
    }

    /**
     * Check if relation can have multiple records
     */
    protected function canMultipleRecordInstance(string $relation): bool
    {
        if (!method_exists($this, $relation)) {
            return false;
        }

        $relationInstance = $this->$relation();

        return $relationInstance instanceof HasMany ||
            $relationInstance instanceof MorphMany ||
            $relationInstance instanceof BelongsToMany ||
            $relationInstance instanceof MorphToMany;
    }

    /**
     * Resolve UUIDs in custom fields
     */
    protected static function resolveUuidsInCustomFields(array $data): array
    {
        foreach ($data as $field => $value) {
            if (is_array($value)) {
                $allUuids = collect($value)->every(fn($v) => is_string($v) && Str::isUuid($v));

                if ($allUuids && class_exists('Modules\Admin\Entities\User')) {
                    $data[$field] = collect($value)
                        ->map(fn($uuid) => \Modules\Admin\Entities\User::where('uuid', $uuid)->value('id'))
                        ->filter()
                        ->values()
                        ->toArray();
                }
            } elseif (is_string($value) && Str::isUuid($value) && class_exists('Modules\Admin\Entities\User')) {
                $data[$field] = \Modules\Admin\Entities\User::where('uuid', $value)->value('id');
            }
        }

        return $data;
    }

    /**
     * Handle exceptions with proper logging
     */
    protected static function handleException(string $event, $model, Exception $e): void
    {
        Log::error("Exception in HandleRelations trait during '{$event}' event", [
            'model' => get_class($model),
            'model_id' => $model->id ?? 'N/A',
            'model_uuid' => $model->uuid ?? 'N/A',
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
    }

    /**
     * Log relation-specific errors
     */
    protected static function logRelationError(string $relation, $model, Exception $e): void
    {
        Log::warning("Relation handling error", [
            'relation' => $relation,
            'model' => get_class($model),
            'model_id' => $model->id ?? 'N/A',
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }

    /**
     * Remove specific keys from JSON column
     */
    public static function removeJsonKeys(Model $model, string $column, array $keys): void
    {
        $data = $model->{$column} ?? [];
        $original = $data;

        foreach ($keys as $key) {
            unset($data[$key]);
        }

        if ($data !== $original) {
            $model->{$column} = $data;
            $model->save();
        }
    }

    public static function exceptionResponse($message, $code = 400)
    {
        // if api request then return json response
        if (request()->wantsJson()) {
            return response()->json([
                'status'  => 'error',
                'message' => $message,
            ], $code);
        }

        return response()->json([
            'status'   => 'error',
            'message'  => $message,
            'platform' => 'web',
        ], $code);
    }
}
