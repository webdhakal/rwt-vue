<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;

class DropTableCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drop:table {tables*}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Drop a table from the database and remove its record from the migrations table';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        // Get the table name from the command argument
        $tables = $this->argument('tables');

        Schema::disableForeignKeyConstraints();
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
                $this->info("Table '$table' dropped successfully.");

                // Remove migration entry
                DB::table('migrations')->where('migration', 'like', "%_create_{$table}_table%")->delete();
                $this->info("Migration record for table '$table' removed from the migrations table.");
            } else {
                $this->error("Table '$table' does not exist.");
            }
        }
        Schema::enableForeignKeyConstraints();
    }
}
