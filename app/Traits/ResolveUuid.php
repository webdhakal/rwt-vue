<?php

namespace App\Traits;

use Illuminate\Support\Str;

trait ResolveUuid
{
    public static function resolveUuidsToIds(array $data): array
    {
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Expected array, got ' . gettype($data));
        }

        foreach ($data as $key => $value) {
            if ($key === 'id') {
                continue;
            }

            if (is_array($value)) {
                // Recursively process arrays
                $data[$key] = array_map(
                    fn($item) => is_array($item)
                        ? static::resolveUuidsToIds($item)
                        : static::resolveUuidValue($key, $item),
                    $value
                );
            } elseif (is_string($value) && Str::isUuid($value)) {
                $modelClass = self::resolveModelFromKey($key);
                if ($modelClass && class_exists($modelClass)) {
                    $id = $modelClass::where('uuid', $value)->value('id');
                    if ($id) {
                        $newKey = Str::snake($key) . '_id';
                        $data[$newKey] = $id;

                        unset($data[$key]);
                    }
                }
            }
        }

        return $data;
    }

    protected static function resolveModelFromKey(string $key): ?string
    {
        $key = Str::singular($key);

        $key = match ($key) {
            'variant', 'variants' => 'ProductVariant',
            'tournamentTeams' => 'Team',
            'player', 'players', 'coach', 'coaches', 'captain', 'captains', 'referee'  => 'User',
            default     => $key
        };

        $modelByKey = getModelClass($key);
        if ($modelByKey && class_exists($modelByKey)) {
            return $modelByKey;
        }

        return null;
    }

    protected static function resolveUuidValue(string $key, mixed $value): mixed
    {
        if (is_string($value) && Str::isUuid($value)) {
            $modelClass = static::resolveModelFromKey($key);
            if ($modelClass && class_exists($modelClass)) {
                return $modelClass::where('uuid', $value)->value('id') ?? null;
            }
        }

        return $value;
    }
}
