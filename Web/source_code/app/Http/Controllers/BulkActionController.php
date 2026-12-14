<?php

namespace App\Http\Controllers;

use App\Enums\StatusEnum;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BulkActionController extends Controller
{
    public function handle(Request $request)
    {
        try {
            $request->validate([
                'model' => 'required|string',
                'action' => 'required|string|in:active,inactive,delete,approved',
                'ids' => 'required|array',
                'ids.*' => 'integer',
            ]);

            $modelName = str_replace('.', '\\', $request->model);
            $modelClass = $this->resolveModelClass($modelName);

            $query = $modelClass::whereIn('id', $request->ids);

            switch ($request->action) {
                case 'active':
                    $query->update(['status' => StatusEnum::ACTIVE]);
                    $message = 'Selected items activated.';
                    break;

                case 'inactive':
                    $query->update(['status' => StatusEnum::INACTIVE]);
                    $message = 'Selected items deactivated.';
                    break;

                case 'approved':
                    $query->update(['status' => StatusEnum::APPROVED]);
                    $message = 'Selected items approved.';
                    break;

                case 'delete':
                    if (config('app.app_demo')) {
                        return errorResponse('This action is disabled in demo mode.');
                    }

                    $query->delete();
                    $message = 'Selected items deleted.';
                    break;

                default:
                    throw new Exception("Invalid action: {$request->action}");
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        } catch (QueryException $e) {
            if ($e->errorInfo[1] == 1451) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot delete: record is in use by another resource.',
                ], 400);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong! Please try again.',
            ], 500);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unexpected error: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Resolve model class from App\Models or active modules.
     */
    protected function resolveModelClass($modelName)
    {
        try {
            $parts = explode('\\', $modelName);
            $parts = array_map(fn ($p) => Str::studly($p), $parts);
            $className = implode('\\', $parts);

            $appModelPath = app_path('Models/'.str_replace('\\', '/', $className).'.php');
            $appModelClass = "App\\Models\\{$className}";

            if (file_exists($appModelPath) && class_exists($appModelClass)) {
                return $appModelClass;
            }

            $statusFile = base_path('modules_statuses.json');

            if (! File::exists($statusFile)) {
                throwException('Module not found');
            }
            if (File::exists($statusFile)) {
                $moduleStatuses = json_decode(file_get_contents($statusFile), true);

                foreach ($moduleStatuses as $moduleName => $active) {
                    if ($active === true) {
                        $moduleClass = "Modules\\{$moduleName}\\Models\\{$className}";
                        if (class_exists($moduleClass)) {
                            return $moduleClass;
                        }
                    }
                }
            }

            throwException("Model '{$className}' not found in App\\Models or active modules.");
        } catch (Exception $e) {
            return catchHandler($e->getMessage());
        }
    }
}
