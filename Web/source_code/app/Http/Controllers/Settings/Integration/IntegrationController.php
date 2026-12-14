<?php

namespace App\Http\Controllers\Settings\Integration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateIntegrationRequest;
use App\Models\Setting\Integration;
use App\Models\Setting\IntegrationSetting;
use App\Services\FileUploadService;
use Exception;
use Illuminate\Support\Facades\DB;

class IntegrationController extends Controller
{
    public function index()
    {
        $data['title'] = _trans('common.Integrations');
        $integrations = Integration::where('status', 'active')
            ->with('settings')
            ->get();

        $data['integrations'] = $integrations->map(function ($integration) {
            // Check if all settings are configured, with special handling for OAuth integrations
            $isConfigured = $integration->settings->every(function ($setting) use ($integration) {
                // For Google Calendar, also check if it's actually connected/authorized
                if ($integration->slug === 'google_calendar') {
                    $googleOAuth = new GoogleOAuthController;

                    return $googleOAuth->isGoogleConnected() && ! empty($setting->value);
                }

                // For Zoom, also check if it's actually connected/authorized
                if ($integration->slug === 'zoom') {
                    $zoomOAuth = new ZoomOAuthController;

                    return $zoomOAuth->isZoomConnected() && ! empty($setting->value);
                }

                return ! empty($setting->value);
            });

            return (object) [
                'id' => $integration->id,
                'name' => $integration->name,
                'slug' => $integration->slug,
                'has_permission' => $integration->has_permission,
                'short_description' => $integration->short_description,
                'integration_steps' => $integration->integration_steps,
                'settings' => $integration->settings,
                'image' => $integration->image,
                'is_configured' => $isConfigured ? 'configured' : 'not_configured',
            ];
        });

        return view('settings.integrations')->with($data);
    }

    public function update(UpdateIntegrationRequest $request)
    {
        DB::beginTransaction();

        try {

            $isGoogleCalendar = false;
            $googleCredentialsPresent = false;
            $isZoom = false;
            $zoomCredentialsPresent = false;

            foreach ($request->except('_token') as $key => $setting) {
                $inputType = $setting['type'] ?? null;
                $newValue = $setting['value'] ?? null;
                $oldValue = $setting['old_value'] ?? null;

                // Check if this is a Google Calendar setting
                if (strpos($key, 'google_calendar') === 0) {
                    $isGoogleCalendar = true;

                    // Check if credentials (client_id, client_secret, project_id) are present
                    if (
                        in_array($key, ['google_calendar_client_id', 'google_calendar_client_secret', 'google_calendar_project_id'])
                        && ! empty($newValue)
                    ) {
                        $googleCredentialsPresent = true;
                    }
                }

                // Check if this is a Zoom setting
                if (strpos($key, 'zoom_') === 0) {
                    $isZoom = true;

                    // Check if credentials (client_id, client_secret) are present
                    if (
                        in_array($key, ['zoom_client_id', 'zoom_client_secret'])
                        && ! empty($newValue)
                    ) {
                        $zoomCredentialsPresent = true;
                    }
                }

                // Skip update if values are identical
                if ($newValue == $oldValue) {
                    continue;
                }

                if ($inputType === 'file' || $inputType === 'image') {
                    if ($request->hasFile("{$key}.value")) {
                        $uploadedFile = $request->file("{$key}.value");

                        // Upload and store using FileUploadService
                        $path = FileUploadService::file($uploadedFile, 'integration-settings');

                        $value = [
                            'disk' => config('filesystems.default'),
                            'files' => [$path],
                        ];

                        // Use model instance to fire events
                        $integrationSetting = IntegrationSetting::where('key', $key)->first();
                        if ($integrationSetting) {
                            $integrationSetting->value = $value;
                            $integrationSetting->save();
                        }
                    }
                } else {
                    // Update simple (non-file) values using model instance to fire events
                    $integrationSetting = IntegrationSetting::where('key', $key)->first();
                    if ($integrationSetting) {
                        $integrationSetting->value = $newValue;
                        $integrationSetting->save();
                    }
                }
            }

            DB::commit();

            // If Google Calendar credentials are present, redirect to Google authorization
            if ($isGoogleCalendar && $googleCredentialsPresent) {
                $googleOAuth = new GoogleOAuthController;

                return $googleOAuth->redirectToGoogle();
            }

            // If Zoom credentials are present, redirect to Zoom authorization
            if ($isZoom && $zoomCredentialsPresent) {
                $zoomOAuth = new ZoomOAuthController;

                return $zoomOAuth->initiateAuth();
            }

            // Cache clearing is now handled by IntegrationSettingObserver

            return redirect()->back()->with('success', _trans('common.Integration updated successfully.'));
        } catch (Exception $e) {
            DB::rollBack();

            return catchHandler($e); // Your global exception handler
        }
    }
}
