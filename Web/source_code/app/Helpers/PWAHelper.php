<?php

namespace App\Helpers;

use Exception;
use Illuminate\Support\Facades\Log;

class PWAHelper
{
    /**
     * Generate manifest.json content from database
     */
    public static function generateManifest()
    {
        // Check if PWA is enabled
        if (! self::isPWAEnabled()) {
            return null; // Return null when PWA is disabled
        }

        $config = self::getConfig();

        // Validate required fields
        $requiredFields = ['name', 'short_name', 'description', 'theme_color', 'background_color', 'display', 'orientation', 'start_url', 'scope'];
        foreach ($requiredFields as $field) {
            if (empty($config[$field])) {
                Log::warning("PWA manifest missing required field: {$field}");

                return null;
            }
        }

        // Create a simple version identifier
        $settingsHash = md5(serialize($config));

        // Get icon settings
        $icons = self::getIconSettings();

        // Get shortcuts
        $shortcuts = self::getShortcuts();

        return [
            'name' => $config['name'],
            'short_name' => $config['short_name'],
            'description' => $config['description'],
            'start_url' => $config['start_url'],
            'display' => $config['display'],
            'background_color' => $config['background_color'],
            'theme_color' => $config['theme_color'],
            'orientation' => $config['orientation'],
            'scope' => $config['scope'],
            'lang' => app()->getLocale(),
            'categories' => ['business', 'productivity'],
            'icons' => $icons,
            'shortcuts' => $shortcuts,
        ];
    }

    /**
     * Check if PWA is enabled from database
     */
    public static function isPWAEnabled()
    {
        return globalSetting('pwa_enabled', 'integration') == '1';
    }

    /**
     * Get PWA configuration from database
     */
    public static function getConfig($key = null)
    {
        if ($key) {
            return globalSetting("pwa_{$key}", 'integration');
        }

        // Return all PWA settings as array
        return [
            'name' => globalSetting('pwa_name', 'integration') ?? 'Trusted HRM',
            'short_name' => globalSetting('pwa_short_name', 'integration') ?? 'Trusted HRM',
            'description' => globalSetting('pwa_description', 'integration') ?? 'Human Resource Management System',
            'theme_color' => globalSetting('pwa_theme_color', 'integration') ?? '#4f46e5',
            'background_color' => globalSetting('pwa_background_color', 'integration') ?? '#ffffff',
            'display' => globalSetting('pwa_display', 'integration') ?? 'standalone',
            'orientation' => globalSetting('pwa_orientation', 'integration') ?? 'portrait-primary',
            'start_url' => globalSetting('pwa_start_url', 'integration') ?? '/',
            'scope' => globalSetting('pwa_scope', 'integration') ?? '/',
        ];
    }

    /**
     * Get PWA icon settings
     */
    public static function getIconSettings()
    {
        $iconSizes = [72, 96, 128, 144, 152, 192, 384, 512];
        $icons = [];

        foreach ($iconSizes as $size) {
            $iconPath = globalSetting("pwa_icon_{$size}x{$size}", 'integration');
            if ($iconPath) {
                $icons[] = [
                    'src' => $iconPath,
                    'sizes' => "{$size}x{$size}",
                    'type' => 'image/png',
                    'purpose' => 'any',
                ];
            }
        }

        // Ensure we have at least the required icons
        if (empty($icons)) {
            Log::warning('PWA manifest has no icons configured');

            return [];
        }

        return $icons;
    }

    /**
     * Get PWA shortcuts from database
     */
    public static function getShortcuts()
    {
        $shortcuts = globalSetting('pwa_shortcuts', 'integration');

        if ($shortcuts && is_string($shortcuts)) {
            try {
                $decoded = json_decode($shortcuts, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            } catch (Exception $e) {
                Log::warning('Failed to decode PWA shortcuts JSON: '.$e->getMessage());
            }
        }

        // Default shortcuts if none set in database
        return [
            [
                'name' => 'Employee',
                'short_name' => 'Employee',
                'description' => 'View system employee',
                'url' => route('user.index'),
                'icons' => [
                    [
                        'src' => globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png',
                        'sizes' => '192x192',
                    ],
                ],
            ],
            [
                'name' => 'Employee Directory',
                'short_name' => 'Employee Directory',
                'description' => 'View employee directory',
                'url' => route('employee-directory.index'),
                'icons' => [
                    [
                        'src' => globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png',
                        'sizes' => '192x192',
                    ],
                ],
            ],
        ];
    }

    /**
     * Get notification configuration from database
     */
    public static function getNotificationConfig()
    {
        $notifications = globalSetting('pwa_notifications', 'integration');

        if ($notifications && is_string($notifications)) {
            try {
                $decoded = json_decode($notifications, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            } catch (Exception $e) {
                Log::warning('Failed to decode PWA notifications JSON: '.$e->getMessage());
            }
        }

        // Default notification config if none set in database
        return [
            'default_icon' => globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png',
            'default_badge' => globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png',
            'vibrate' => [100, 50, 100],
            'actions' => [
                [
                    'action' => 'explore',
                    'title' => 'View',
                    'icon' => globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png',
                ],
                [
                    'action' => 'close',
                    'title' => 'Close',
                    'icon' => globalSetting('pwa_icon_192x192', 'integration') ?? '/pwa-icons/icon-192x192.png',
                ],
            ],
        ];
    }

    /**
     * Check if service worker should be registered
     */
    public static function shouldRegisterServiceWorker()
    {
        return self::isPWAEnabled(); // Always register if PWA is enabled
    }

    /**
     * Check if push notifications are enabled
     */
    public static function arePushNotificationsEnabled()
    {
        return self::isPWAEnabled(); // Always enable if PWA is enabled
    }

    /**
     * Get PWA status for current user from database
     */
    public static function getPWAStatus()
    {
        return [
            'is_enabled' => self::isPWAEnabled(),
            'features' => [
                'offline_support' => true, // Always enabled if PWA is enabled
                'push_notifications' => true, // Always enabled if PWA is enabled
                'background_sync' => true, // Always enabled if PWA is enabled
                'install_prompt' => true, // Always enabled if PWA is enabled
            ],
            'is_mobile' => true, // Simplified - no mobile detection needed
            'cache_urls' => [], // No caching enabled
            'manifest_url' => url('/manifest.json'),
            'service_worker_url' => url('/sw.js'),
        ];
    }
}
