<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class ImportDatabase extends Command
{
    protected $signature = 'db:import';
    protected $description = 'Import database from a predefined SQL file';

    public function handle()
    {
        // Default SQL file path (can be overridden in config)
        $sqlFile = config('database.import_sql_file', base_path('medisafe.sql'));

        try {
            // Validate SQL file existence
            if (!File::exists($sqlFile)) {
                throw new \Exception("SQL file {$sqlFile} not found");
            }

            // Read and execute SQL file
            $this->executeSqlFile($sqlFile);

            $this->info("Successfully imported SQL file: {$sqlFile}");
            Log::info("SQL file {$sqlFile} imported successfully");
        } catch (\Exception $e) {
            Log::error("SQL import failed: {$e->getMessage()}");
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }

        return 0;
    }

    private function executeSqlFile(string $sqlFile): void
    {
        $sql = File::get($sqlFile);

        // Optional: strip dangerous inserts
        $lines = explode(";\n", $sql);
        $filteredSql = collect($lines)->reject(function ($statement) {
            return str_contains($statement, 'INSERT INTO `cache`')
                || str_contains($statement, 'INSERT INTO `sessions`');
        })->implode(";\n");

        DB::unprepared($filteredSql);

        // Optional: optimize tables
        $tables = DB::select('SHOW TABLES');
        foreach ($tables as $table) {
            $tableName = array_values((array)$table)[0];
            DB::statement("OPTIMIZE TABLE `{$tableName}`");
        }
    }
}
