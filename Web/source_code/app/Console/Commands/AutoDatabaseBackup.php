<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Company;
use App\Repositories\DatabaseBackupRepository;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class AutoDatabaseBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-database-backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically create database backup on the last day of every month at 11:59 PM';

    /**
     * Execute the console command.
     */
    public function handle(DatabaseBackupRepository $repository)
    {
        try {
            // Get default company and branch for console context
            $company = Company::first();
            $companyId = $company?->id ?? 1;

            $branch = Branch::where('company_id', $companyId)->first();
            $branchId = $branch?->id ?? 1;

            $connection = DB::getDefaultConnection();
            $config = config("database.connections.{$connection}");
            $driver = $config['driver'];

            // Create backup directory if it doesn't exist
            /*
             * storage/, NOT public/.
             *
             * This wrote a complete dump of the tenant's database into the WEB
             * ROOT - a downloadable copy of every employee record, salary and
             * attendance entry at a guessable URL, needing no authentication.
             * It only ever failed to land there because the directory could not
             * be created; a successful run would have published it.
             *
             * Downloads are unaffected: DatabaseBackupController::download()
             * streams the file with response()->download() through an
             * authenticated route, so it never needed to be web-served.
             */
            $backupDir = storage_path('app/backups/database');
            if (! File::exists($backupDir)) {
                File::makeDirectory($backupDir, 0755, true);
            }

            // Generate filename based on database driver
            $extension = ($driver === 'sqlite') ? '.sqlite' : '.sql';
            $filename = 'backup_'.date('Y-m-d_His').$extension;
            $filepath = $backupDir.'/'.$filename;

            // Create backup record with pending status
            $backup = $repository->store([
                'file_name' => $filename,
                'file_path' => $filepath,
                'size' => 0,
                'status' => 'processing',
                'created_by' => null,
                'company_id' => $companyId,
                'branch_id' => $branchId,
            ]);

            $this->info("Creating automatic database backup: {$filename}");

            $exitCode = Artisan::call('db:backup', [
                '--backup-id' => $backup->id,
                '--filepath' => $filepath,
            ]);

            if ($exitCode !== 0) {
                // Refresh backup record to get the actual error message
                $backup->refresh();
                $errorMessage = $backup->error_message ?? 'Database backup command failed';
                throw new Exception($errorMessage);
            }

            $this->info('Automatic database backup created successfully');

            return Command::SUCCESS;

        } catch (Exception $e) {
            Log::error('Automatic database backup error: '.$e->getMessage());
            $this->error('Database backup error: '.$e->getMessage());

            if (isset($backup)) {
                $repository->update($backup->id, [
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            return Command::FAILURE;
        }
    }
}
