<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\Artisan;

class TableUpCommand extends Command
{
    protected $signature = 'table:up {table?} {backupTable?}';
    protected $description = 'Reimport data from a backup table into the main table, generating fake data for missing columns';

    public function handle(): void
    {
        $table = $this->argument('table') ?? $this->ask('Enter the table name');

        $backupTable = $this->argument('backupTable');
        if ($backupTable === null) {
            $backupTable = $this->ask("Enter the backup table name (leave blank for default)");
            if (empty(trim($backupTable))) {
                $backupTable = "backup_{$table}_" . date('Ymd');
            }
        }

        if (!Schema::hasTable($table)) {
            $this->warn("Table [{$table}] does not exist. Attempting to run migrations...");
            Artisan::call('migrate', ['--force' => true]);

            if (!Schema::hasTable($table)) {
                $this->error("Migration did not create the [{$table}] table. Please check your migration files.");
                return;
            }

            $this->info("Migration completed and table [{$table}] is now available.");
        }

        Schema::disableForeignKeyConstraints();

        [$columns, $types, $nullable] = $this->fetchColumnInfo($table);
        $faker = Faker::create();
        $this->reimportData($table, $backupTable, $columns, $types, $nullable, $faker);

        Schema::enableForeignKeyConstraints();

        if ($this->confirm("Delete backup table(s) matching backup_{$table}_*?")) {
            $this->dropMatchedBackupTables($table);
        }
    }

    protected function dropMatchedBackupTables($table)
    {
        $matches = DB::select("
            SELECT table_name AS table_name
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
              AND table_name LIKE ?
        ", ["backup_{$table}_%"]);

        if (empty($matches)) {
            $this->warn("No matching backup tables found for [backup_{$table}_*].");
            return;
        }

        foreach ($matches as $match) {
            Schema::dropIfExists($match->table_name);
            $this->info("Deleted table [{$match->table_name}]");
        }
    }

    protected function fetchColumnInfo(string $table): array
    {
        $info = collect(DB::select("
            SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = ? AND TABLE_SCHEMA = DATABASE()
        ", [$table]))->keyBy('COLUMN_NAME');

        return [
            $info->keys()->all(),
            $info->mapWithKeys(fn($col) => [$col->COLUMN_NAME => $col->DATA_TYPE])->all(),
            $info->filter(fn($col) => $col->IS_NULLABLE === 'YES')->keys()->all(),
        ];
    }

    protected function reimportData(
        string $table,
        string $backupTable,
        array $columns,
        array $types,
        array $nullable,
        \Faker\Generator $faker
    ): void {
        if (!Schema::hasTable($backupTable)) {
            $this->warn("No Backup table [{$backupTable}] found.");
            return;
        }

        $backupRows = DB::table($backupTable)->get();

        foreach ($backupRows as $row) {
            $data = json_decode($row->data, true);
            $data = $this->sanitizeData($data, $columns, $types);

            foreach (array_diff($columns, array_keys($data)) as $col) {
                $data[$col] = in_array($col, $nullable)
                    ? null
                    : $this->generateFakeData($faker, $types[$col], $col);
            }

            try {
                DB::table($table)->insert($data);
            } catch (\Exception $e) {
                $this->error("Insert failed for backup row [{$row->id}]: {$e->getMessage()}");
            }

            $this->info("Data successfully reimported into [{$table}] from [{$backupTable}].");
        }
    }

    protected function sanitizeData(array $data, array $columns, array $types): array
    {
        return array_filter($data, function ($value, $key) use ($columns, $types) {
            return in_array($key, $columns) && (
                !isset($types[$key]) || $this->isCompatibleType($value, $types[$key])
            );
        }, ARRAY_FILTER_USE_BOTH);
    }

    protected function isCompatibleType($value, string $type): bool
    {
        if (is_null($value)) return true;

        return match ($type) {
            'string', 'varchar', 'text'       => is_string($value),
            'integer', 'bigint'               => is_int($value) || (is_numeric($value) && (int)$value == $value),
            'float', 'double', 'decimal'      => is_numeric($value),
            'boolean'                         => is_bool($value) || in_array($value, [0, 1, '0', '1']),
            'date', 'datetime', 'timestamp'   => is_string($value) && strtotime($value) !== false,
            'json'                            => is_array($value) || (is_string($value) && json_decode($value, true) !== null),
            default                           => true,
        };
    }

    protected function generateFakeData(\Faker\Generator $faker, string $type, string $name)
    {
        return match ($type) {
            'string', 'varchar', 'text' => match (true) {
                str_contains($name, 'email')   => $faker->unique()->safeEmail,
                str_contains($name, 'name')    => $faker->name,
                str_contains($name, 'address') => $faker->address,
                str_contains($name, 'phone')   => $faker->phoneNumber,
                default                        => $faker->word,
            },
            'integer', 'bigint'         => $faker->numberBetween(1, 1000),
            'float', 'double', 'decimal' => $faker->randomFloat(2, 0, 1000),
            'boolean'                   => $faker->boolean,
            'date'                      => $faker->date(),
            'datetime', 'timestamp'     => $faker->dateTime()->format('Y-m-d H:i:s'),
            'json'                      => json_encode($faker->words(3)),
            default                     => null,
        };
    }
}
