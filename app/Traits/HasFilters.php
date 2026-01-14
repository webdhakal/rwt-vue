<?php

namespace App\Traits;

use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HasFilters
{
    public function scopeFilter(Builder $query, ?array $filters = null): Builder
    {
        $filters = request()->input('filters', []);

        if (!is_array($filters)) {
            return $query;
        }

        $allowedColumns   = $this->getFilterableColumns();
        $operatorMap      = $this->getOperatorMap();
        $allowedOperators = array_values($operatorMap);
        $allowedPeriods   = $this->getAllowedTimePeriods();
        $reservedKeys     = $this->filterColumns(); // ['operator', 'period', 'search', 'having', ...]

        $grouped = [];          // For column-based filters (will be merged into IN if duplicates)
        $specialFilters = [];   // For true special filters: search, having, period, etc.

        /**
         * STEP 1: Parse all incoming filters
         */
        foreach ($filters as $key => $filterValue) {
            // Case 1: Direct special filter like ?filters[search]=test
            if (is_string($key) && in_array($key, $reservedKeys)) {
                $specialFilters[] = [$key => $filterValue];
                continue;
            }

            // Case 2: Numeric indexed filter array, e.g. filters[0][type]=percentage
            if (is_numeric($key) && is_array($filterValue)) {
                // Check if it contains a reserved key → true special filter
                $hasReserved = false;
                foreach ($reservedKeys as $reserved) {
                    if (array_key_exists($reserved, $filterValue)) {
                        $hasReserved = true;
                        break;
                    }
                }

                if ($hasReserved) {
                    $specialFilters[] = $filterValue;
                } else {
                    // Treat as regular column filter: find the column key
                    $column = $this->extractColumnKey($filterValue);
                    if ($column) {
                        $grouped[$column]['column']   = $column;
                        $grouped[$column]['operator'] = $filterValue['operator'] ?? '=';
                        $grouped[$column]['values'][] = $filterValue[$column] ?? null;
                    }
                    // If no column found and no reserved keys → ignore or log
                }
                continue;
            }

            // Case 3: Direct column filter like ?filters[type]=percentage
            // (not inside array, just key => value)
            if (is_string($key) && !in_array($key, $reservedKeys)) {
                $grouped[$key]['column']   = $key;
                $grouped[$key]['operator'] = '=';
                $grouped[$key]['values'][] = $filterValue;
                continue;
            }

            // Fallback: if it's an array but not numeric-indexed
            if (is_array($filterValue)) {
                $column = $this->extractColumnKey($filterValue);
                if ($column) {
                    $grouped[$column]['column']   = $column;
                    $grouped[$column]['operator'] = $filterValue['operator'] ?? '=';
                    $grouped[$column]['values'][] = $filterValue[$column] ?? null;
                } else {
                    // Might be a special filter object
                    $specialFilters[] = $filterValue;
                }
            }
        }

        /**
         * STEP 2: Merge duplicate column filters into IN clauses
         */
        $mergedColumnFilters = [];
        foreach ($grouped as $item) {
            $values = array_values(array_unique(array_filter($item['values'])));

            $mergedColumnFilters[] = [
                'column'   => $item['column'],
                'operator' => count($values) > 1 ? 'IN' : $item['operator'],
                'value'    => count($values) > 1 ? $values : ($values[0] ?? null),
            ];
        }

        /**
         * STEP 3: Combine column filters + special filters
         */
        $allFilters = array_merge($mergedColumnFilters, $specialFilters);

        /**
         * STEP 4: Apply all filters
         */
        foreach ($allFilters as $filter) {
            if (!is_array($filter)) {
                continue;
            }

            // Global search: supports both ?filters[search]=test and filters[0][search]=test
            if (isset($filter['search'])) {
                $this->applySearchFilter($query, $filter['search']);
                continue;
            }

            // Having filter
            if (isset($filter['having'])) {
                $this->applyHavingFilter($query, $filter['having']);
                continue;
            }

            // Period-based time filter (supports both simple and structured formats)
            if (isset($filter['period'])) {
                // 1. Try to get explicit column from filter
                $column = $filter['column'] ?? null;

                // 2. Fallback: try to extract column from the filter array keys (like in old format)
                if (!$column) {
                    $column = $this->extractColumnKey($filter);
                }

                // 3. Ultimate fallback: use a default column (very useful for simple ?filters[period]=...)
                if (!$column) {
                    $column =  'created_at';
                }

                if (!in_array($filter['period'], $allowedPeriods)) {
                    continue;
                }

                if (!$this->isColumnAllowed($column, $allowedColumns)) {
                    continue;
                }

                $value = $this->castFilterValue($filter['value'] ?? null);
                $this->applyTimeFilter($query, $column, $filter['period'], $value);
                continue;
            }

            // Availability filters (if still needed)
            if (isset($filter['available_until'])) {
                $this->applyAvailabilityUntilFilter($query, $filter['available_until']);
                continue;
            }
            if (isset($filter['available_between'])) {
                $this->applyAvailabilityBetweenFilter($query, $filter['available_between']['start'], $filter['available_between']['end']);
                continue;
            }

            // Regular column filter
            $column = $filter['column'] ?? $this->extractColumnKey($filter);
            if (!$column) {
                continue;
            }

            $value = $filter['value'] ?? ($filter[$column] ?? null);
            $operatorKey = Str::upper(Arr::get($filter, 'operator', '='));
            $operator = $operatorMap[$operatorKey] ?? null;

            if (!$operator || !in_array($operator, $allowedOperators)) {
                continue;
            }

            if (!$this->isColumnAllowed($column, $allowedColumns)) {
                continue;
            }

            // NULL operators
            if ($operator === 'IS NULL') {
                $query->whereNull($column);
                continue;
            }
            if ($operator === 'IS NOT NULL') {
                $query->whereNotNull($column);
                continue;
            }

            if ($this->requiresValue($operator) && $this->isEmpty($value)) {
                continue;
            }

            $processedValue = $this->processFilterValue($column, $value, $operator);

            if ($this->hasMappedColumns($column)) {
                $this->applyMappedColumnFilter($query, $column, $operator, $processedValue);
            } elseif (str_contains($column, '.')) {
                $this->applyRelationshipFilter($query, $column, $operator, $processedValue);
            } else {
                $this->applyWhereCondition($query, $column, $operator, $processedValue);
            }
        }

        return $query;
    }

    private function extractColumnKey(array|string $filter): ?string
    {
        if (!is_array($filter)) return null;

        foreach ($filter as $key => $value) {
            if (!in_array($key, $this->filterColumns())) {
                return $key; // the actual column name
            }
        }

        return null;
    }

    private function filterColumns(): array
    {
        return [
            'operator',
            'period',
            'search',
            'having',
            'available_until',
            'available_between'
        ];
    }

    // NEW: Apply filter for existence of relationships
    protected function applyHavingFilter(Builder $query, string $relationship): void
    {
        $parts = explode('.', $relationship);
        $model = $query->getModel();

        // Validate the first relationship exists
        $firstRelation = array_shift($parts);
        if (!method_exists($model, $firstRelation)) {
            Log::warning("Model " . get_class($model) . " does not have a {$firstRelation}() relationship.", compact('relationship'));
            return;
        }

        // Apply whereHas for the relationship
        $query->whereHas($firstRelation, function ($q) use ($parts) {
            if (count($parts)) {
                // Handle nested relationships
                $this->applyNestedHavingFilter($q, implode('.', $parts));
            }
            // No additional conditions needed for simple existence check
        });
    }

    // NEW: Handle nested relationships for having filter
    protected function applyNestedHavingFilter(Builder $query, string $relationship): void
    {
        $parts = explode('.', $relationship);
        $query->whereHas(array_shift($parts), function ($q) use ($parts) {
            if (count($parts)) {
                $this->applyNestedHavingFilter($q, implode('.', $parts));
            }
        });
    }

    protected function applyMappedColumnFilter(Builder $query, string $virtualColumn, string $operator, $value): void
    {
        $mapping = $this->getColumnMappings()[$virtualColumn] ?? [];

        // Handle both simple array and new ['columns' => [], 'mode' => 'or'] structure
        $mappedColumns = $mapping['columns'] ?? (is_array($mapping) ? $mapping : []);
        $mode = strtolower($mapping['mode'] ?? 'or');

        $processedValue = $this->processFilterValue($virtualColumn, $value, $operator);

        // If no columns to filter, skip
        if (empty($mappedColumns)) {
            Log::warning("No mapped columns found for '{$virtualColumn}'.");
            return;
        }

        $query->where(function ($q) use ($mappedColumns, $operator, $processedValue, $mode) {
            foreach ($mappedColumns as $index => $column) {
                $boolean = $mode ?? ($index === 0 ? 'and' : 'or');

                if (str_contains($column, '.')) {
                    $this->applyRelationshipFilter($q, $column, $operator, $processedValue, $boolean);
                } else {
                    $method = ($boolean === 'or') ? 'orWhere' : 'where';
                    $q->$method($column, $operator, $processedValue);
                }
            }
        });
    }

    protected function applyAvailabilityUntilFilter(Builder $query, $cutoff): void
    {
        // Exclude models that have overlapping games
        // $query->whereDoesntHave('games', function ($q) use ($cutoff) {
        //     $q->where(function ($q) use ($cutoff) {
        //         $q->where('start_time', '<', $cutoff)
        //             ->where('end_time', '>', now());
        //     });
        // });
    }

    protected function applyAvailabilityBetweenFilter(Builder $query, $start, $end): void
    {
        try {
            $startTime = Carbon::parse($start);
            $endTime = Carbon::parse($end);
        } catch (Exception $e) {
            Log::error('Invalid available_between filter values', compact('start', 'end', 'e'));
            return;
        }

        $query->whereDoesntHave('games', function ($q) use ($startTime, $endTime) {
            $q->where(function ($q) use ($startTime, $endTime) {
                $q->where(function ($q) use ($startTime, $endTime) {
                    $q->where('start_time', '<', $endTime)
                        ->where('end_time', '>', $startTime);
                });
            });
        });
    }

    protected function applySearchFilter(Builder $query, string $searchTerm): void
    {
        $columns = $this->getSearchableColumns();
        $query->where(function ($q) use ($columns, $searchTerm) {
            foreach ($columns as $index => $column) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $searchValue = "%{$searchTerm}%";

                if ($this->hasMappedColumns($column)) {
                    foreach ($this->getColumnMappings()[$column] as $mapped) {
                        $q->$method($mapped, 'LIKE', $searchValue);
                        $method = 'orWhere';
                    }
                } elseif (str_contains($column, '.')) {
                    $this->applyRelationshipFilter($q, $column, 'LIKE', $searchValue, $method === 'orWhere' ? 'or' : 'and');
                } else {
                    $q->$method($column, 'LIKE', $searchValue);
                }
            }
        });
    }

    protected function applyRelationshipFilter(Builder $query, string $column, string $operator, $value, string $boolean = 'and'): void
    {
        $parts = explode('.', $column);
        $columnName = array_pop($parts);
        $method = $boolean === 'or' ? 'orWhereHas' : 'whereHas';

        $query->$method(array_shift($parts), function ($q) use ($parts, $columnName, $operator, $value) {
            count($parts)
                ? $this->applyNestedWhereHas($q, $parts, $columnName, $operator, $value)
                : $this->applyWhereCondition($q, $columnName, $operator, $value);
        });
    }

    protected function applyNestedWhereHas(Builder $query, array $relations, string $column, string $operator, $value): void
    {
        $query->whereHas(array_shift($relations), function ($q) use ($relations, $column, $operator, $value) {
            count($relations)
                ? $this->applyNestedWhereHas($q, $relations, $column, $operator, $value)
                : $this->applyWhereCondition($q, $column, $operator, $value);
        });
    }

    protected function applyWhereCondition(Builder $query, string $column, string $operator, $value): void
    {
        $operator = strtoupper($operator);

        match ($operator) {
            'IN'     => $query->whereIn($column, (array) $value),
            'NOT IN' => $query->whereNotIn($column, (array) $value),
            'LIKE'   => $query->where($column, 'LIKE', $value),
            default  => $query->where($column, $operator, $value),
        };
    }

    protected function applyTimeFilter(Builder $query, string $column, string $period, $value = null): void
    {
        try {
            // Normalize timezone
            $timezone = config('app.timezone', 'UTC');
            $today = Carbon::today($timezone);

            $ranges = [
                'today'      => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
                'yesterday'  => [$today->copy()->subDay()->startOfDay(), $today->copy()->subDay()->endOfDay()],
                'this_week'  => [$today->copy()->startOfWeek()->startOfDay(), $today->copy()->endOfWeek()->endOfDay()],
                'last_week'  => [$today->copy()->subWeek()->startOfWeek()->startOfDay(), $today->copy()->subWeek()->endOfWeek()->endOfDay()],
                'this_month' => [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfMonth()->endOfDay()],
                'last_month' => [$today->copy()->subMonth()->startOfMonth()->startOfDay(), $today->copy()->subMonth()->endOfMonth()->endOfDay()],
                'this_year'  => [$today->copy()->startOfYear()->startOfDay(), $today->copy()->endOfYear()->endOfDay()],
                'last_year'  => [$today->copy()->subYear()->startOfYear()->startOfDay(), $today->copy()->subYear()->endOfYear()->endOfDay()],
            ];


            // Support dot notation for relationships
            if (!Str::contains($column, '.')) {
                $table = $query->getModel()->getTable();

                if (Schema::hasColumn($table, $column)) {
                    $type = Schema::getColumnType($table, $column);
                    if (!in_array($type, ['date', 'datetime', 'timestamp'])) {
                        Log::warning("Column '{$column}' is not a valid date column. Type: {$type}");
                        return;
                    }
                } else {
                    Log::warning("Column '{$column}' not found in table '{$table}'");
                    return;
                }
            }

            if ($period === 'range') {
                $this->applyRangeFilter($query, $column, $value);
            } elseif (isset($ranges[$period])) {
                $query->whereBetween($column, $ranges[$period]);
            } else {
                Log::warning("Unsupported period '{$period}' for time filtering.");
            }
        } catch (\Throwable $e) {
            Log::error("Error applying time filter on column '{$column}' with period '{$period}'", ['exception' => $e]);
        }
    }

    protected function applyRangeFilter(Builder $query, string $column, $value): void
    {
        if (!is_array($value) || !isset($value['start'], $value['end'])) {
            Log::warning("Invalid range filter values for column '{$column}'.", compact('value'));
            return;
        }

        try {
            $start = Carbon::parse($value['start'], config('app.timezone', 'UTC'))->startOfDay();
            $end = Carbon::parse($value['end'], config('app.timezone', 'UTC'))->endOfDay();

            if ($start->gt($end)) {
                Log::warning("Invalid date range for column '{$column}': start date is after end date.", compact('start', 'end'));
                return;
            }

            $query->whereBetween($column, [$start, $end]);
        } catch (Exception $e) {
            Log::error('Range filter error', compact('column', 'value', 'e'));
        }
    }

    protected function processFilterValue(string $column, $value, string $operator)
    {
        if (in_array(strtoupper($operator), ['IN', 'NOT IN'])) {
            return is_string($value) ? explode(',', $value) : (array) $value;
        }

        if (strtoupper($operator) === 'LIKE' && is_string($value) && !str_contains($value, '%')) {
            return "%{$value}%";
        }

        if (strpos($column, '.') === false && Schema::hasColumn($this->getTable(), $column)) {
            $type = Schema::getColumnType($this->getTable(), $column);

            return match ($type) {
                'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                'integer', 'bigint', 'decimal', 'float', 'double' => is_numeric($value) ? $value : null,
                default => $value,
            };
        }

        return $value;
    }

    protected function getOperatorMap(): array
    {
        return [
            '=='          => '=',
            '!='          => '!=',
            '>='          => '>=',
            '<='          => '<=',
            '='           => '=',
            '>'           => '>',
            '<'           => '<',
            'LIKE'        => 'LIKE',
            'IN'          => 'IN',
            'NOT IN'      => 'NOT IN',
            'IS NULL'     => 'IS NULL',
            'IS NOT NULL' => 'IS NOT NULL',
        ];
    }

    protected function isColumnAllowed(string $column, array $allowed): bool
    {
        $isAllowed = str_contains($column, '.') || $this->hasMappedColumns($column)
            || (empty($allowed) && Schema::hasColumn($this->getTable(), $column))
            || in_array($column, $allowed);

        if (!$isAllowed) {
            Log::warning("Column '{$column}' is not allowed for filtering. Allowed columns: " . implode(', ', $allowed));
        }

        return $isAllowed;
    }

    protected function requiresValue(string $operator): bool
    {
        return !in_array(strtoupper($operator), ['IS NULL', 'IS NOT NULL']);
    }

    protected function isEmpty($value): bool
    {
        return is_null($value) || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value));
    }

    protected function getFilterableColumns(): array
    {
        return static::$filterableColumns ?? [];
    }

    protected function getSearchableColumns(): array
    {
        return static::$searchableColumns ?? [];
    }

    protected function getColumnMappings(): array
    {
        return static::$columnMappings ?? [];
    }

    protected function hasMappedColumns(string $column): bool
    {
        return !empty($this->getColumnMappings()[$column] ?? []);
    }

    protected function getAllowedTimePeriods(): array
    {
        $periods = function_exists('allowed_filter_time_periods')
            ? allowed_filter_time_periods()
            : ['today', 'yesterday', 'this_week', 'last_week', 'this_month', 'last_month', 'this_year', 'last_year', 'range'];

        return $periods;
    }

    protected function castFilterValue($value): mixed
    {
        return match ($value) {
            'active' => 1,
            'inactive' => 0,
            default => $value,
        };
    }
}
