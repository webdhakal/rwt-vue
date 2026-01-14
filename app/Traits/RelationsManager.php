<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Arr;
use ReflectionClass;
use ReflectionMethod;

trait RelationsManager
{
    /**
     * Cache of relations for the model.
     *
     * @var array
     */
    protected static $relationsList = [];

    /**
     * Flag to indicate if relations have been initialized.
     *
     * @var bool
     */
    protected static $relationsInitialized = false;

    /**
     * List of supported relation classes.
     *
     * @var array
     */
    protected static $relationClasses = [
        HasOne::class,
        HasMany::class,
        BelongsTo::class,
        BelongsToMany::class,
        HasOneThrough::class,
        HasManyThrough::class,
        MorphTo::class,
        MorphOne::class,
        MorphMany::class,
        MorphToMany::class,
    ];

    /**
     * Scope a query to include all defined relations dynamically.
     *
     * @param int $depth Maximum depth for nested relations
     * @return Builder
     */
    public static function withAll(int $depth = 1): Builder
    {
        $relations = Arr::flatten(static::getAllRelations(depth: $depth));
        return $relations ? self::with($relations) : self::query();
    }

    /**
     * Get all relation method names defined in the model.
     *
     * @param string|null $type Filter by relation type (e.g., HasOne::class)
     * @param int $depth Maximum depth for nested relations
     * @return array
     */
    public static function getAllRelations(string $type = null, int $depth = 1): array
    {
        if (!self::$relationsInitialized) {
            self::initAllRelations($depth);
        }

        return $type ? (self::$relationsList[$type] ?? []) : self::$relationsList['all'];
    }

    /**
     * Initialize all relations for the model.
     *
     * @param int $depth Maximum depth for nested relations
     * @return void
     */
    protected static function initAllRelations(int $depth = 1): void
    {
        self::$relationsInitialized = true;
        self::$relationsList = ['all' => []];

        $reflect = new ReflectionClass(static::class);

        foreach ($reflect->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            // Skip methods that are not relations
            if ($method->getName() === '__construct' || $method->getNumberOfParameters() > 0) {
                continue;
            }

            $relationType = null;

            // Check return type hint if available
            if ($method->hasReturnType()) {
                $returnType = (string) $method->getReturnType();
                if (in_array($returnType, self::$relationClasses) || is_subclass_of($returnType, Relation::class)) {
                    $relationType = $returnType;
                }
            }

            // Fallback: Try calling the method if no return type or not a known relation
            if (!$relationType) {
                try {
                    $instance = new static;
                    $return = $instance->{$method->getName()}();
                    if ($return instanceof Relation) {
                        $relationType = get_class($return);
                    }
                } catch (\Exception $e) {
                    // Skip if method call fails (e.g., requires database connection)
                    continue;
                }
            }

            if ($relationType) {
                $relationName = $method->getName();
                self::$relationsList[$relationType][] = $relationName;
                self::$relationsList['all'][] = $relationName;

                // Handle nested relations if depth allows
                if ($depth > 1) {
                    try {
                        $instance = new static;
                        $relation = $instance->{$relationName}();
                        $relatedModel = $relation->getRelated();
                        $nestedReflect = new ReflectionClass($relatedModel);

                        foreach ($nestedReflect->getMethods(ReflectionMethod::IS_PUBLIC) as $nestedMethod) {
                            if ($nestedMethod->getName() === '__construct' || $nestedMethod->getNumberOfParameters() > 0) {
                                continue;
                            }

                            $nestedRelationType = null;

                            if ($nestedMethod->hasReturnType()) {
                                $nestedReturnType = (string) $nestedMethod->getReturnType();
                                if (in_array($nestedReturnType, self::$relationClasses) || is_subclass_of($nestedReturnType, Relation::class)) {
                                    $nestedRelationType = $nestedReturnType;
                                }
                            }

                            if (!$nestedRelationType) {
                                try {
                                    $nestedReturn = $relatedModel->{$nestedMethod->getName()}();
                                    if ($nestedReturn instanceof Relation) {
                                        $nestedRelationType = get_class($nestedReturn);
                                    }
                                } catch (\Exception $e) {
                                    // Skip if method call fails
                                    continue;
                                }
                            }

                            if ($nestedRelationType) {
                                $nestedRelationName = $relationName . '.' . $nestedMethod->getName();
                                self::$relationsList[$nestedRelationType][] = $nestedRelationName;
                                self::$relationsList['all'][] = $nestedRelationName;
                            }
                        }
                    } catch (\Exception $e) {
                        // Skip if relation or nested model cannot be instantiated
                        continue;
                    }
                }
            }
        }
    }
}
