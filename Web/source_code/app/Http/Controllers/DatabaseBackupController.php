<?php

namespace App\Http\Controllers;

use App\Jobs\DatabaseBackupJob;
use App\Repositories\DatabaseBackupRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class DatabaseBackupController extends Controller
{
    public function __construct(
        protected DatabaseBackupRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Database Backup');
        $data['backups'] = $this->repository->getPaginateData($request);

        return view('database-backup.index')->with($data);
    }

    public function store(Request $request)
    {
        try {
            $connection = DB::getDefaultConnection();
            $config = config("database.connections.{$connection}");
            $driver = $config['driver'];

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

            $extension = ($driver === 'sqlite') ? '.sqlite' : '.sql';
            $filename = 'backup_'.date('Y-m-d_His').$extension;
            $filepath = $backupDir.'/'.$filename;

            $backup = $this->repository->store([
                'file_name' => $filename,
                'file_path' => $filepath,
                'size' => 0,
                'status' => 'processing',
                'created_by' => Auth::id(),
                'company_id' => getCompanyId(),
                'branch_id' => getBranchId(),
            ]);

            DatabaseBackupJob::dispatch($backup->id, $filepath)
                ->onQueue('default');

            return response()->json([
                'success' => true,
                'message' => _trans('common.Backup process started successfully. The backup will complete shortly.'),
                'backup_id' => $backup->id,
            ]);

        } catch (Exception $e) {
            Log::error('Database backup error: '.$e->getMessage());
            if (isset($backup)) {
                $this->repository->update($backup->id, [
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => _trans('common.Backup failed: ').$e->getMessage(),
            ], 500);
        }
    }

    public function download($id)
    {
        try {
            $backup = $this->repository->show($id);
            if (! $backup) {
                return redirect()->back()->with('error', _trans('common.Backup not found'));
            }

            if (! file_exists($backup->file_path)) {
                return redirect()->back()->with('error', _trans('common.Backup file not found'));
            }

            return response()->download($backup->file_path, $backup->file_name);

        } catch (Exception $e) {
            Log::error('Backup download error: '.$e->getMessage());

            return redirect()->back()->with('error', _trans('common.Download failed'));
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('database.backup.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error('Backup delete error: '.$e->getMessage());

            return redirect()->back()->with('error', $e->getMessage() ?? _trans('common.Something went wrong'));
        }
    }
}
