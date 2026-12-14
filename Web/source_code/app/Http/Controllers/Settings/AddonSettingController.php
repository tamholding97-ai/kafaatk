<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateAddonSettingsRequest;
use App\Models\Setting\AddonSetting;
use App\Services\FileUploadService;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AddonSettingController extends Controller
{
    public function index()
    {
        $data['title'] = _trans('common.Addon Settings');
        $data['settings'] = AddonSetting::where('status', 'active')
            ->get()
            ->groupBy('module');

        return view('settings.addon_settings', compact('data'));
    }

    public function update(UpdateAddonSettingsRequest $request)
    {
        DB::beginTransaction();

        try {
            foreach ($request->except('_token') as $key => $setting) {
                $inputType = $setting['type'] ?? null;
                $newValue = $setting['value'] ?? null;
                $oldValue = $setting['old_value'] ?? null;

                // Skip update if values are identical
                if ($newValue == $oldValue) {
                    continue;
                }

                if ($inputType === 'file' || $inputType === 'image') {
                    if ($request->hasFile("{$key}.value")) {
                        $uploadedFile = $request->file("{$key}.value");

                        // Upload and store using FileUploadService
                        $path = FileUploadService::file($uploadedFile, 'addon-settings');

                        $value = [
                            'disk' => config('filesystems.default'),
                            'files' => [$path],
                        ];

                        AddonSetting::where('key', $key)->update([
                            'value' => $value,
                        ]);
                    }
                } else {
                    // Update simple (non-file) values
                    AddonSetting::where('key', $key)->update([
                        'value' => $newValue,
                    ]);
                }
            }

            DB::commit();

            Cache::forget('addon_settings');

            return redirect()->back()->with('success', _trans('common.Settings updated successfully.'));
        } catch (Exception $e) {
            DB::rollBack();

            return catchHandler($e); // Your global exception handler
        }
    }
}
