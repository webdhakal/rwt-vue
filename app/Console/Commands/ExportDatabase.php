<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class ExportDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:export';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export the current database and store it in the project root';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbHost = config('database.connections.mysql.host');
        $filePath = base_path('medisafe.sql');

        if (!$dbName || !$dbUser || !$dbHost) {
            $this->error('Database configuration is incomplete. Please check your .env file.');
            return 1;
        }

        $command = [
            'mysqldump',
            '-h',
            $dbHost,
            '-u',
            $dbUser,
            $dbPass ? "-p$dbPass" : '',
            $dbName
        ];

        $this->info('Exporting database...');

        $result = Process::run($command);

        if (!$result->successful()) {
            $this->error('Error exporting the database: ' . $result->errorOutput());
            return 1;
        }

        File::put($filePath, $result->output());
        $this->info("Database exported successfully to {$filePath}");

        return 0;
    }
}
