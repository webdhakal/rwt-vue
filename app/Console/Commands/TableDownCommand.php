<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Carbon\Carbon;

class TableDownCommand extends Command
{
    protected $signature = 'table:down {tables?*} {--force : Skip backup}';
    protected $description = 'Drop database tables, optionally back up data, and clean up migration records';

    public function handle(): void
    {
        $tables = $this->argument('tables');

        if (empty($tables)) {
            $input = $this->ask('Enter table names separated by commas (e.g., users,posts,orders)');
            $tables = array_filter(array_map('trim', explode(',', $input)));
        }

        if (empty($tables)) {
            $this->error('No table names provided. Aborting.');
            return;
        }

        Schema::disableForeignKeyConstraints();

        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                $this->error("❌ Table [{$table}] does not exist.");
                continue;
            }

            $this->backupTable($table);
            $this->dropTable($table);
            $this->removeMigrationEntries($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    protected function backupTable(string $table): void
    {
        // Skip backup if --force is used
        if ($this->option('force')) {
            $this->warn("⚠️ Force mode enabled — skipping backup for [{$table}].");
            return;
        }

        $backupTable = "backup_{$table}_" . Carbon::now()->format('Ymd');

        // If backup table already exists, drop it first
        if (Schema::hasTable($backupTable)) {
            Schema::drop($backupTable);
            $this->warn("⚠️ Existing backup table [{$backupTable}] found and deleted.");
        }

        // Create new backup table
        Schema::create($backupTable, function (Blueprint $t) {
            $t->id();
            $t->json('data')->nullable();
            $t->timestamps();
        });

        // Insert rows as backup
        $rows = DB::table($table)->get();

        foreach ($rows as $row) {
            DB::table($backupTable)->insert([
                'data' => json_encode($row),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->info("✅ Data from [{$table}] backed up to [{$backupTable}].");
    }

    protected function dropTable(string $table): void
    {
        Schema::dropIfExists($table);
        $this->info("🗑️  Table [{$table}] dropped.");
    }

    protected function removeMigrationEntries(string $table): void
    {
        $deleted = DB::table('migrations')
            ->where('migration', 'like', "%_create_{$table}_table")
            ->orWhere('migration', 'like', "%_add_%{$table}_table")
            ->delete();

        if ($deleted) {
            $this->info("🧹 Migration entries for [{$table}] removed.");
        } else {
            $this->warn("⚠️ No migration entries found for [{$table}].");
        }
    }
}
