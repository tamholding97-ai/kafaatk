<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateBrandSettingRequest;
use App\Models\Setting\BrandSetting;
use App\Services\FileUploadService;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrandSettingController extends Controller
{
    public function index()
    {
        $data['title'] = _trans('common.Brandings');
        $data['fontFamilies'] = $this->getGoogleFonts();
        $data['fontFamilies'] = collect($this->getGoogleFonts())->mapWithKeys(function ($fontFamily) {
            return [$fontFamily => $fontFamily];
        })->toArray();

        $brandSettings = BrandSetting::all();

        $data['brand_fields'] = [];

        foreach ($brandSettings as $setting) {
            $platform = $setting->platform ?? 'web';

            $inputInfo = $setting->input_info;

            if (! is_array($inputInfo)) {
                continue;
            }

            $type = $inputInfo['type'] ?? 'text';

            $group = ($type === 'color') ? 'colors' : 'other_fields';

            $data['brand_fields'][$platform][$group][] = $setting;
        }

        return view('settings.brand_setting')->with($data);
    }

    // public function update(Request $request)

    private function getGoogleFonts()
    {
        $apiKey = globalSetting('google_font_app_key', 'integration');

        if (isset($apiKey)) {
            $fonts = Cache::get('google_fonts_list');
            if (! $fonts) {
                // Request to retrieve all fonts
                $response = Http::get('https://www.googleapis.com/webfonts/v1/webfonts?key='.$apiKey);
                $fontFamilies = $response->json('items');
                // Extract font families only
                $fonts = array_map(function ($font) {
                    return $font['family'];
                }, $fontFamilies ?? []);
                // Cache the results for a day
                Cache::put('google_fonts_list', $fonts, now()->addDay());
            }

            return $fonts;
        } else {
            Log::error('Google Fonts API key not found in environment or settings.');

            return [];
        }
    }

    public function update(UpdateBrandSettingRequest $request)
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
                        $path = FileUploadService::file($uploadedFile, 'brand-settings');

                        $value = [
                            'disk' => config('filesystems.default'),
                            'files' => [$path],
                        ];

                        BrandSetting::where('key', $key)->update([
                            'value' => $value,
                        ]);
                    }
                } else {
                    // Update simple (non-file) values
                    BrandSetting::where('key', $key)->update([
                        'value' => $newValue,
                    ]);
                }
            }

            DB::commit();

            Cache::forget('brand_settings');

            return redirect()->back()->with('success', _trans('common.Integration updated successfully.'));
        } catch (Exception $e) {
            DB::rollBack();

            return catchHandler($e); // Your global exception handler
        }
    }
}
