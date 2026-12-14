<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddonStoreRequest;
use App\Services\AddonService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Nwidart\Modules\Facades\Module;
use Throwable;

class AddonController extends Controller
{
    public function __construct(
        protected AddonService $addonService
    ) {}

    /**
     * Display the addon installer page with all installed addons
     */
    public function index()
    {
        $data['title'] = _trans('common.Addon Manager');
        $data['addons'] = $this->addonService->getAllAddons();

        return view('addons.index')->with($data);
    }

    /**
     * Upload and validate addon ZIP file
     */
    public function upload(AddonStoreRequest $request)
    {
        $file = $request->file('addon_file');

        if ($file->getClientOriginalExtension() !== 'zip') {
            return back()->with('error', _trans('common.Invalid file type. Only ZIP allowed'));
        }

        $result = $this->addonService->extractToTemp($file);

        if (! $result['success']) {
            return back()->with('error', implode(', ', $result['errors']));
        }

        return redirect()->route('addons.preview', ['token' => $result['token']]);
    }

    /**
     * Show addon preview/confirmation page
     */
    public function preview(string $token)
    {
        $previewData = $this->addonService->getPreviewData($token);

        if (! $previewData) {
            return redirect()
                ->route('addons.index')
                ->with('error', _trans('common.Invalid or expired preview token'));
        }

        $data['title'] = _trans('common.Install Addon');
        $data['token'] = $token;
        $data['addon_info'] = $previewData['addon_info'];
        $data['root_folder'] = $previewData['root_folder'];
        $data['already_exists'] = $previewData['already_exists'] ?? false;
        $data['existing_module'] = $previewData['existing_module'] ?? false;
        $data['install_steps'] = $this->addonService->getInstallStepsForWizard($token);

        return view('addons.preview')->with($data);
    }

    /**
     * Get installation steps for wizard (AJAX)
     */
    public function getInstallSteps(string $token)
    {
        $steps = $this->addonService->getInstallStepsForWizard($token);

        if (empty($steps)) {
            return errorResponse(_trans('common.Unable to fetch installation steps'));
        }

        return successResponse(_trans('common.Steps fetched successfully'), $steps);
    }

    /**
     * Execute a single installation step (AJAX)
     */
    public function executeStep(Request $request, string $token)
    {
        $request->validate([
            'step_index' => 'required|integer|min:0',
        ]);

        $stepIndex = $request->input('step_index');
        $result = $this->addonService->executeSingleStep($token, $stepIndex);

        if (! $result['success']) {
            return errorResponse($result['message']);
        }

        return successResponse($result['message'], [
            'step_type' => $result['step_type'] ?? null,
            'skipped' => $result['skipped'] ?? false,
        ]);
    }

    /**
     * Upload plugin files to Modules directory (AJAX)
     */
    public function uploadPlugin(string $token)
    {
        $result = $this->addonService->uploadPlugin($token);

        if (! $result['success']) {
            return errorResponse($result['message']);
        }

        return successResponse($result['message'], [
            'addon_name' => $result['addon_name'] ?? null,
            'already_uploaded' => $result['already_uploaded'] ?? false,
        ]);
    }

    /**
     * Complete installation after all steps (AJAX)
     */
    public function completeInstall(string $token)
    {
        $result = $this->addonService->completeInstallation($token);

        if (! $result['success']) {
            return errorResponse($result['message']);
        }

        return successResponse($result['message']);
    }

    /**
     * Start installation wizard for an existing module
     */
    public function startInstallation(string $addon)
    {
        try {
            // Check if module exists
            if (! Module::has($addon)) {
                return redirect()
                    ->route('addons.index')
                    ->with('error', _trans('common.Module not found'));
            }

            // Check if already installed
            if ($this->addonService->isInstalled($addon)) {
                return redirect()
                    ->route('addons.index')
                    ->with('error', _trans('common.Module is already installed'));
            }

            // Create a preview token for the existing module
            $token = $this->addonService->createPreviewForExistingModule($addon);

            if (! $token) {
                return redirect()
                    ->route('addons.index')
                    ->with('error', _trans('common.Failed to initialize installation'));
            }

            // Redirect to preview/installation wizard
            return redirect()->route('addons.preview', $token);
        } catch (Throwable $e) {
            Log::error('Failed to start installation for existing module', [
                'addon' => $addon,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('addons.index')
                ->with('error', _trans('common.An error occurred'));
        }
    }

    /**
     * Install addon from temp storage
     */
    public function install(string $token)
    {
        $result = $this->addonService->installFromTemp($token);

        if (! $result['success']) {
            return redirect()
                ->route('addons.index')
                ->with('error', $result['message']);
        }

        return redirect()
            ->route('addons.index')
            ->with('success', _trans('common.Addon installed successfully!'));
    }

    /**
     * Cancel addon installation and cleanup temp files
     */
    public function cancelInstall(string $token)
    {
        $this->addonService->cleanupTemp($token);

        return redirect()
            ->route('addons.index')
            ->with('info', _trans('common.Installation cancelled'));
    }

    /**
     * Change addon status (enable/disable)
     */
    public function changeStatus(Request $request)
    {
        $request->validate([
            'addon' => 'required|string',
        ]);

        $addonName = $request->addon;
        $enable = ! \Nwidart\Modules\Facades\Module::isEnabled($addonName);

        $result = $this->addonService->changeStatus($addonName, $enable);

        if (! $result['success']) {
            return errorResponse($result['message']);
        }

        return successResponse($result['message']);
    }

    /**
     * Delete an addon
     */
    public function delete(string $addon)
    {
        $result = $this->addonService->deleteAddon($addon);

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', _trans('common.Addon deleted successfully'));
    }

    /**
     * Serve module icon from Modules directory
     */
    public function getModuleIcon(string $module)
    {
        $iconPath = module_path($module, 'icon.png');

        if (! file_exists($iconPath)) {
            // Return default icon
            $defaultIcon = public_path('assets/images/gallery/icon_default.png');
            if (file_exists($defaultIcon)) {
                return response()->file($defaultIcon);
            }
            abort(404);
        }

        return response()->file($iconPath);
    }
}
