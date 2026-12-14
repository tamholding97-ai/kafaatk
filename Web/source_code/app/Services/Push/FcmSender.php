<?php

namespace App\Services\Push;

use App\Models\Central\PushSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Firebase Cloud Messaging, HTTP v1, with no Firebase SDK.
 *
 * `kreait/firebase-php`, `google/auth` and every JWT library are absent from
 * vendor/, and `composer install/update` is blocked in this product (see
 * CLAUDE.md) - so pulling one in is an out-of-band dependency change that would
 * hold this work up indefinitely.
 *
 * FCM v1 needs an OAuth2 access token from a service account, which needs an
 * RS256-signed JWT. `openssl_sign` and Guzzle are both already available, and
 * the whole exchange is about eighty lines, so it is done here directly. No
 * third-party code is involved in sending a push.
 *
 * ISOLATION. This class never chooses recipients. It is handed a list of tokens
 * that the caller has already read from the CURRENT tenant's database, and it
 * sends to exactly those. FCM has no channel-authorisation concept - a token is
 * a bearer capability to reach one device - so "only ever send to tokens read
 * from the resolved tenant" is the entire isolation guarantee, and it is
 * enforced at the call site rather than here.
 */
class FcmSender
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** Google issues one-hour tokens; refresh a little early. */
    private const TOKEN_TTL = 3300;

    /**
     * Send one notification to many device tokens.
     *
     * @param  array<int,string>  $tokens
     * @param  array<string,string>  $data  arbitrary key/value payload
     * @return array{sent:int, invalid:array<int,string>} invalid = tokens FCM rejected as dead
     */
    public function send(array $tokens, string $title, string $body, array $data = []): array
    {
        $tokens = array_values(array_unique(array_filter($tokens)));

        if ($tokens === []) {
            return ['sent' => 0, 'invalid' => []];
        }

        $setting = PushSetting::current();

        if (! $setting?->isUsable()) {
            return ['sent' => 0, 'invalid' => []];
        }

        try {
            $accessToken = $this->accessToken($setting);
        } catch (Throwable $e) {
            Log::error('FCM: could not obtain an access token', ['error' => $e->getMessage()]);

            return ['sent' => 0, 'invalid' => []];
        }

        $sent = 0;
        $invalid = [];
        $endpoint = 'https://fcm.googleapis.com/v1/projects/'.$setting->projectId().'/messages:send';

        /*
         * One request per token. FCM v1 removed multicast; the batch endpoint
         * needs multipart assembly for marginal gain at this volume. If a
         * workspace ever fans out to thousands of devices this becomes the thing
         * to revisit - the callers already run on the queue, so it is latency in
         * a worker rather than in a request.
         */
        foreach ($tokens as $token) {
            try {
                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => ['title' => $title, 'body' => $body],
                            // Values must be strings; FCM rejects the message otherwise.
                            'data' => array_map(fn ($v) => (string) $v, $data),
                            'android' => ['priority' => 'high'],
                            'apns' => ['headers' => ['apns-priority' => '10']],
                        ],
                    ]);

                if ($response->successful()) {
                    $sent++;

                    continue;
                }

                /*
                 * UNREGISTERED / INVALID_ARGUMENT on the token means the app was
                 * uninstalled or the token rotated. Reported back so the caller
                 * can delete it - otherwise dead tokens accumulate forever and
                 * every future send wastes a request on each one.
                 */
                $status = $response->json('error.details.0.errorCode')
                    ?? $response->json('error.status');

                if (in_array($status, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true)
                    || $response->status() === 404) {
                    $invalid[] = $token;

                    continue;
                }

                Log::warning('FCM: send rejected', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);
            } catch (Throwable $e) {
                // One unreachable device must not stop the rest of the fan-out.
                Log::warning('FCM: send failed', ['error' => $e->getMessage()]);
            }
        }

        return ['sent' => $sent, 'invalid' => $invalid];
    }

    /**
     * A Google OAuth2 access token for the service account.
     *
     * Cached on the CENTRAL cache store rather than the tenant-prefixed one:
     * the credentials are platform-wide, and caching per tenant would mint a
     * fresh token for every workspace on every send.
     */
    private function accessToken(PushSetting $setting): string
    {
        $key = 'fcm_access_token_'.md5((string) $setting->clientEmail());

        return Cache::store(config('cache.default'))->remember($key, self::TOKEN_TTL, function () use ($setting) {
            $now = time();

            $claims = [
                'iss' => $setting->clientEmail(),
                'scope' => self::SCOPE,
                'aud' => self::TOKEN_URL,
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            $jwt = $this->signJwt($claims, $setting->privateKey());

            $response = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Google rejected the service-account assertion: '
                    .$response->json('error_description', 'HTTP '.$response->status()));
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * RS256-signed JWT, by hand.
     *
     * This is the whole reason no Firebase SDK is needed. Base64URL is base64
     * with two characters swapped and the padding removed - getting that wrong
     * produces a token Google rejects with a message that does not say why, so
     * it is spelled out rather than inlined.
     */
    private function signJwt(array $claims, string $privateKey): string
    {
        $encode = fn (array $part) => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');

        $signingInput = $encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$encode($claims);

        $key = openssl_pkey_get_private($privateKey);

        if ($key === false) {
            throw new \RuntimeException('The service-account private key could not be read. '
                .'Check the JSON was pasted whole, including the BEGIN/END lines.');
        }

        $signature = '';

        if (! openssl_sign($signingInput, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Failed to sign the service-account assertion.');
        }

        return $signingInput.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }
}
