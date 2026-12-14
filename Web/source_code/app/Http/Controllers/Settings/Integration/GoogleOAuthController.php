<?php

namespace App\Http\Controllers\Settings\Integration;

use App\Http\Controllers\Controller;
use App\Models\Setting\IntegrationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleOAuthController extends Controller
{
    /**
     * Redirect to Google OAuth authorization URL
     */
    public function redirectToGoogle()
    {
        try {
            $settings = $this->getGoogleSettings();

            if (! $settings) {
                return redirect()->route('manage.integrations.view')
                    ->with('error', 'Google Calendar credentials not configured.');
            }

            $authUrl = 'https://accounts.google.com/o/oauth2/auth?'.http_build_query([
                'client_id' => $settings['client_id'],
                'redirect_uri' => $settings['redirect_uri'],
                'scope' => 'https://www.googleapis.com/auth/calendar https://www.googleapis.com/auth/calendar.events',
                'response_type' => 'code',
                'access_type' => 'offline',
                'prompt' => 'consent',
                'state' => csrf_token(),
            ]);

            // Log the redirect URI being sent to Google for debugging
            Log::info('Google OAuth Authorization Request', [
                'redirect_uri' => $settings['redirect_uri'],
                'client_id' => substr($settings['client_id'] ?? '', 0, 20).'...',
                'auth_url_preview' => substr($authUrl, 0, 100).'...',
            ]);

            return redirect($authUrl);
        } catch (\Exception $e) {
            Log::error('Google OAuth authorization error: '.$e->getMessage());

            return redirect()->route('manage.integrations.view')
                ->with('error', 'Failed to initialize Google authorization.');
        }
    }

    /**
     * Handle Google OAuth callback
     */
    public function callback(Request $request)
    {
        try {
            if ($request->has('error')) {
                return redirect()->route('manage.integrations.view')
                    ->with('error', 'Google authorization was denied.');
            }

            $code = $request->get('code');
            if (! $code) {
                return redirect()->route('manage.integrations.view')
                    ->with('error', 'Invalid authorization code received.');
            }

            $settings = $this->getGoogleSettings();
            if (! $settings) {
                return redirect()->route('manage.integrations.view')
                    ->with('error', 'Google Calendar credentials not configured.');
            }

            // Exchange code for access token
            $response = Http::post('https://oauth2.googleapis.com/token', [
                'client_id' => $settings['client_id'],
                'client_secret' => $settings['client_secret'],
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $settings['redirect_uri'],
            ]);

            if (! $response->successful()) {
                Log::error('Google token exchange failed: '.$response->body());

                return redirect()->route('manage.integrations.view')
                    ->with('error', 'Failed to obtain access token from Google.');
            }

            $tokenData = $response->json();

            // Store tokens securely with error handling
            try {
                $this->storeTokens($tokenData);

                // Test the calendar connection (without user info)
                $this->testCalendarConnection($tokenData['access_token']);

                return redirect()->route('manage.integrations.view', ['integration' => 'google_calendar'])
                    ->with('success', 'Google Calendar connected successfully!');

            } catch (\Exception $tokenError) {
                Log::error('Failed to store Google tokens or test connection: '.$tokenError->getMessage());

                // Clean up any partial data
                $this->clearGoogleTokens();

                return redirect()->route('manage.integrations.view')
                    ->with('error', 'Failed to save Google Calendar authorization. Please try connecting again.');
            }

        } catch (\Exception $e) {
            Log::error('Google OAuth callback error: '.$e->getMessage());

            // Clean up any partial data on error
            $this->clearGoogleTokens();

            return redirect()->route('manage.integrations.view')
                ->with('error', 'Failed to complete Google authorization. Please try again.');
        }
    }

    /**
     * Disconnect Google Calendar integration
     */
    public function disconnect()
    {
        try {
            // Remove stored tokens
            IntegrationSetting::where('integration_slug', 'google_calendar')
                ->where('key', 'google_access_token')
                ->update(['value' => '']);

            IntegrationSetting::where('integration_slug', 'google_calendar')
                ->where('key', 'google_refresh_token')
                ->update(['value' => '']);

            return redirect()->route('manage.integrations.view', ['integration' => 'google_calendar'])
                ->with('success', 'Google Calendar disconnected successfully.');

        } catch (\Exception $e) {
            Log::error('Google disconnect error: '.$e->getMessage());

            return redirect()->route('manage.integrations.view')
                ->with('error', 'Failed to disconnect Google Calendar.');
        }
    }

    /**
     * Check if Google Calendar is connected and authorized
     */
    public function status()
    {
        try {
            $isConnected = $this->isGoogleConnected();
            $callbackUrl = $this->getConsistentCallbackUrl();

            return response()->json([
                'connected' => $isConnected,
                'authorize_url' => $isConnected ? null : route('google.oauth.auth'),
                'disconnect_url' => $isConnected ? route('google.oauth.disconnect') : null,
                'callback_url' => $callbackUrl, // Include callback URL for debugging
                'app_url' => config('app.url'),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'connected' => false,
                'error' => 'Failed to check Google Calendar status.',
            ]);
        }
    }

    /**
     * Debug endpoint to get callback URL
     */
    public function debugCallbackUrl()
    {
        try {
            $callbackUrl = $this->getConsistentCallbackUrl();
            $appUrl = config('app.url');
            $parsedUrl = parse_url($appUrl);

            return response()->json([
                'callback_url' => $callbackUrl,
                'app_url' => $appUrl,
                'parsed_app_url' => $parsedUrl,
                'instruction' => 'Copy the callback_url above and add it to your Google Cloud Console OAuth 2.0 Client ID authorized redirect URIs.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to generate callback URL: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Google Calendar settings
     */
    private function getGoogleSettings()
    {
        $settings = IntegrationSetting::where('integration_slug', 'google_calendar')
            ->whereIn('key', ['google_calendar_client_id', 'google_calendar_client_secret'])
            ->pluck('value', 'key');

        if ($settings->count() < 2) {
            return null;
        }

        return [
            'client_id' => $settings['google_calendar_client_id'] ?? null,
            'client_secret' => $settings['google_calendar_client_secret'] ?? null,
            'redirect_uri' => $this->getConsistentCallbackUrl(),
        ];
    }

    /**
     * Store OAuth tokens
     */
    private function storeTokens(array $tokenData)
    {
        try {
            // Store access token
            IntegrationSetting::updateOrCreate(
                [
                    'integration_slug' => 'google_calendar',
                    'key' => 'google_access_token',
                ],
                [
                    'value' => $tokenData['access_token'],
                    'status' => 'active',
                ]
            );

            // Store refresh token (if provided)
            if (isset($tokenData['refresh_token'])) {
                IntegrationSetting::updateOrCreate(
                    [
                        'integration_slug' => 'google_calendar',
                        'key' => 'google_refresh_token',
                    ],
                    [
                        'value' => $tokenData['refresh_token'],
                        'status' => 'active',
                    ]
                );
            }

            // Store token expiry
            $expiresAt = now()->addSeconds($tokenData['expires_in'] ?? 3600);
            IntegrationSetting::updateOrCreate(
                [
                    'integration_slug' => 'google_calendar',
                    'key' => 'google_token_expires_at',
                ],
                [
                    'value' => $expiresAt->toISOString(),
                    'status' => 'active',
                ]
            );

            Log::info('Google Calendar tokens stored successfully. Expires at: '.$expiresAt->toISOString());

            return true;

        } catch (\Exception $e) {
            Log::error('Error storing Google Calendar tokens: '.$e->getMessage());
            throw $e; // Re-throw to allow calling code to handle the error
        }
    }

    /**
     * Clear Google tokens (for cleanup on errors)
     */
    private function clearGoogleTokens()
    {
        try {
            IntegrationSetting::where('integration_slug', 'google_calendar')
                ->whereIn('key', ['google_access_token', 'google_refresh_token', 'google_token_expires_at'])
                ->update(['value' => '']);

        } catch (\Exception $e) {
            Log::error('Error clearing Google tokens: '.$e->getMessage());
        }
    }

    /**
     * Test Google Calendar connection (without user info)
     */
    private function testCalendarConnection(string $accessToken): void
    {
        // Test calendar API access instead of userinfo
        $response = Http::withToken($accessToken)
            ->get('https://www.googleapis.com/calendar/v3/calendars/primary');

        if (! $response->successful()) {
            throw new \Exception('Failed to access Google Calendar API');
        }

        // No need to store user info - just verify the connection works
    }

    /**
     * Check if Google Calendar is connected
     */
    public function isGoogleConnected(): bool
    {
        $accessToken = IntegrationSetting::where('integration_slug', 'google_calendar')
            ->where('key', 'google_access_token')
            ->value('value');

        if (! $accessToken) {
            return false;
        }

        return true;
    }

    /**
     * Generate Google Meet link
     */
    public function generateMeetingLink()
    {
        try {
            if (! $this->isGoogleConnected()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Google Calendar is not connected. Please configure Google Calendar integration first.',
                ], 400);
            }

            $settings = $this->getGoogleSettings();
            if (! $settings) {
                return response()->json([
                    'success' => false,
                    'error' => 'Google Calendar settings not found.',
                ], 400);
            }

            $tokens = $this->getStoredTokens();
            if (! $tokens) {
                return response()->json([
                    'success' => false,
                    'error' => 'Google Calendar access token not found.',
                ], 400);
            }

            // Check if token is expired and refresh if needed
            $accessToken = $tokens['access_token'];
            if ($this->isTokenExpired($tokens['expires_at'])) {
                Log::info('Google Calendar token expired, attempting to refresh...');
                $newAccessToken = $this->refreshAccessToken($settings, $tokens['refresh_token']);
                if (! $newAccessToken) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Failed to refresh Google Calendar access token. Please re-authorize.',
                    ], 400);
                }
                $accessToken = $newAccessToken;
                Log::info('Google Calendar token refreshed successfully');
            }

            // Create a Google Calendar event with Google Meet
            $eventData = [
                'summary' => 'HRM Meeting - '.now()->format('Y-m-d H:i'),
                'start' => [
                    'dateTime' => now()->addMinutes(5)->toISOString(),
                    'timeZone' => config('app.timezone', 'UTC'),
                ],
                'end' => [
                    'dateTime' => now()->addHour()->toISOString(),
                    'timeZone' => config('app.timezone', 'UTC'),
                ],
                'conferenceData' => [
                    'createRequest' => [
                        'requestId' => uniqid(),
                        'conferenceSolutionKey' => [
                            'type' => 'hangoutsMeet',
                        ],
                    ],
                ],
            ];

            $response = Http::withToken($accessToken)
                ->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                    'conferenceDataVersion' => 1,
                ]);

            // Create event with Google Meet
            $eventResponse = Http::withToken($accessToken)
                ->post('https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1', $eventData);

            if ($eventResponse->successful()) {
                $event = $eventResponse->json();
                $meetLink = $event['conferenceData']['entryPoints'][0]['uri'] ?? null;

                if ($meetLink) {
                    return response()->json([
                        'success' => true,
                        'link' => $meetLink,
                        'event_id' => $event['id'],
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'error' => 'Google Meet link was not generated.',
                    ], 400);
                }
            } else {
                // If unauthorized (401), clear tokens to disconnect the integration
                if ($eventResponse->status() === 401) {
                    Log::warning('Google Calendar unauthorized - clearing tokens');
                    $this->clearGoogleTokens();
                }

                Log::error('Failed to create Google Calendar event', ['response' => $eventResponse->body()]);

                return response()->json([
                    'success' => false,
                    'error' => 'Failed to create Google Calendar event.',
                ], 400);
            }

        } catch (\Exception $e) {
            Log::error('Google Meet generation error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'An error occurred while generating the Google Meet link.',
            ], 500);
        }
    }

    /**
     * Get stored OAuth tokens
     */
    private function getStoredTokens(): ?array
    {
        $tokens = IntegrationSetting::where('integration_slug', 'google_calendar')
            ->whereIn('key', ['google_access_token', 'google_refresh_token', 'google_token_expires_at'])
            ->pluck('value', 'key');

        $accessToken = $tokens['google_access_token'] ?? null;
        $refreshToken = $tokens['google_refresh_token'] ?? null;
        $expiresAt = $tokens['google_token_expires_at'] ?? null;

        if (! $accessToken) {
            return null;
        }

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Generate Google Meet link with meeting data (for form submission)
     */
    public function generateMeetingLinkWithData(array $meetingData): ?string
    {
        try {
            $settings = $this->getGoogleSettings();
            if (! $settings) {
                throw new \Exception('Google Calendar settings not found');
            }

            $tokens = $this->getStoredTokens();
            if (! $tokens) {
                throw new \Exception('Google Calendar not connected. Please authorize first.');
            }

            // Check if token is expired and refresh if needed
            $accessToken = $tokens['access_token'];
            if ($this->isTokenExpired($tokens['expires_at'])) {
                Log::info('Google Calendar token expired, attempting to refresh...');
                $newAccessToken = $this->refreshAccessToken($settings, $tokens['refresh_token']);
                if (! $newAccessToken) {
                    throw new \Exception('Failed to refresh Google Calendar access token. Please re-authorize.');
                }
                $accessToken = $newAccessToken;
                Log::info('Google Calendar token refreshed successfully');
            }

            // Create event with Google Meet
            $eventData = [
                'summary' => $meetingData['summary'],
                'start' => [
                    'dateTime' => $meetingData['start_time'],
                    'timeZone' => $meetingData['timezone'],
                ],
                'end' => [
                    'dateTime' => date('c', strtotime($meetingData['start_time'].' +'.$meetingData['duration'].' minutes')),
                    'timeZone' => $meetingData['timezone'],
                ],
                'conferenceData' => [
                    'createRequest' => [
                        'requestId' => 'meeting-'.uniqid(),
                        'conferenceSolutionKey' => [
                            'type' => 'hangoutsMeet',
                        ],
                    ],
                ],
            ];

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$accessToken,
                'Content-Type' => 'application/json',
            ])->post('https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1', $eventData);

            if ($response->successful()) {
                $event = $response->json();
                if (isset($event['conferenceData']['entryPoints'][0]['uri'])) {
                    return $event['conferenceData']['entryPoints'][0]['uri'];
                }
            }

            // If unauthorized (401), clear tokens to disconnect the integration
            if ($response->status() === 401) {
                Log::warning('Google Calendar unauthorized - clearing tokens');
                $this->clearGoogleTokens();
            }

            throw new \Exception('Failed to create Google Calendar event: '.$response->body());
        } catch (\Exception $e) {
            Log::error('Google Meet creation error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Check if the current access token is expired
     */
    private function isTokenExpired(?string $expiresAt): bool
    {
        if (! $expiresAt) {
            return true;
        }

        try {
            return now()->isAfter($expiresAt);
        } catch (\Exception $e) {
            Log::warning('Error checking token expiration: '.$e->getMessage());

            return true; // Assume expired if we can't check
        }
    }

    /**
     * Refresh the access token using refresh token
     */
    private function refreshAccessToken(array $settings, ?string $refreshToken): ?string
    {
        try {
            if (! $refreshToken) {
                Log::error('Google Calendar refresh token not found');

                return null;
            }

            $tokenResponse = Http::post('https://oauth2.googleapis.com/token', [
                'client_id' => $settings['client_id'],
                'client_secret' => $settings['client_secret'],
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if (! $tokenResponse->successful()) {
                Log::error('Google Calendar token refresh failed: '.$tokenResponse->body());

                return null;
            }

            $tokenData = $tokenResponse->json();
            $accessToken = $tokenData['access_token'] ?? null;

            if ($accessToken) {
                // Preserve existing refresh token if not provided in refresh response
                // (Google doesn't always return refresh_token on refresh)
                if (! isset($tokenData['refresh_token'])) {
                    $existingRefreshToken = IntegrationSetting::where('integration_slug', 'google_calendar')
                        ->where('key', 'google_refresh_token')
                        ->value('value');
                    if ($existingRefreshToken) {
                        $tokenData['refresh_token'] = $existingRefreshToken;
                    }
                }

                // Update stored tokens
                $this->storeTokens($tokenData);
                Log::info('Google Calendar access token refreshed successfully');

                return $accessToken;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Google Calendar token refresh error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Get consistent callback URL that matches the app configuration
     */
    private function getConsistentCallbackUrl(): string
    {
        $appUrl = config('app.url');
        $parsedUrl = parse_url($appUrl);
        $scheme = $parsedUrl['scheme'] ?? 'https';
        $host = $parsedUrl['host'] ?? 'onest-hrm.dev';
        $port = isset($parsedUrl['port']) ? ':'.$parsedUrl['port'] : '';

        $callbackUrl = $scheme.'://'.$host.$port.'/auth/google/callback';

        // Log the generated callback URL for debugging
        Log::info('Google OAuth Callback URL Generated', [
            'callback_url' => $callbackUrl,
            'app_url' => $appUrl,
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'parsed_url' => $parsedUrl,
        ]);

        return $callbackUrl;
    }
}
