<?php

namespace App\Http\Controllers;

use App\Helpers\PWAHelper;
use Illuminate\Http\JsonResponse;

class PWAController extends Controller
{
    /**
     * Generate dynamic manifest.json
     */
    public function manifest(): JsonResponse
    {
        $manifest = PWAHelper::generateManifest();

        // If PWA is disabled, return 404 to prevent install prompt
        if ($manifest === null) {
            return response()->json(['error' => 'PWA is disabled'], 404);
        }

        return response()
            ->json($manifest, 200, [], JSON_UNESCAPED_SLASHES)
            ->header('Content-Type', 'application/manifest+json')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    /**
     * Test PWA functionality
     */
    public function test(): JsonResponse
    {
        $pwaHelper = new PWAHelper;

        $testResults = [
            'pwa_enabled' => $pwaHelper::isPWAEnabled(),
            'manifest' => $pwaHelper::generateManifest(),
            'config' => $pwaHelper::getConfig(),
            'service_worker' => [
                'should_register' => $pwaHelper::shouldRegisterServiceWorker(),
                'push_notifications_enabled' => $pwaHelper::arePushNotificationsEnabled(),
            ],
            'icons' => $pwaHelper::getIconSettings(),
            'shortcuts' => $pwaHelper::getShortcuts(),
            'notifications' => $pwaHelper::getNotificationConfig(),
            'pwa_status' => $pwaHelper::getPWAStatus(),
        ];

        return response()->json($testResults);
    }

    public function offline()
    {
        return view('pwa.offline');
    }
}
