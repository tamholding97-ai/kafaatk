<?php

namespace App\Jobs;

use App\Repositories\DatabaseBackupRepository;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class DatabaseBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 2;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 3600; // 1 hour timeout for large databases

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected int $backupId,
        protected string $filepath
    ) {
        $this->timeout = (int) config('database.backup_timeout', 3600);
    }

    /**
     * Execute the job.
     */
    public function handle(DatabaseBackupRepository $repository): void
    {
        try {
            $exitCode = Artisan::call('db:backup', [
                '--backup-id' => $this->backupId,
                '--filepath' => $this->filepath,
            ]);

            if ($exitCode !== 0) {
                $backup = $repository->show($this->backupId);
                if ($backup) {
                    $backup->refresh();
                    $errorMessage = $backup->error_message ?? 'Database backup command failed';
                    throw new Exception($errorMessage);
                }
                throw new Exception('Database backup command failed');
            }
        } catch (Exception $e) {
            $repository->update($this->backupId, [
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Exception $exception): void
    {
        $repository = app(DatabaseBackupRepository::class);
        $repository->update($this->backupId, [
            'status' => 'failed',
            'error_message' => $exception ? $exception->getMessage() : 'Backup job failed due to timeout or system error',
        ]);
    }
}
