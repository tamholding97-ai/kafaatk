<?php

use App\Exceptions\DepictableException;
use App\Models\Company;
use App\Models\Setting\AddonSetting;
use App\Models\Setting\BrandSetting;
use App\Models\Setting\IntegrationSetting;
use App\Models\Setting\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Modules\Notification\Services\MailService;
use Nwidart\Modules\Facades\Module;
use Stevebauman\Location\Facades\Location;
use Symfony\Component\HttpFoundation\Response;

if (! function_exists('menuActiveByRoute')) {
    function menuActiveByRoute($routes, $activeClass = 'active')
    {
        $routes = (array) $routes;

        foreach ($routes as $route) {
            if (request()->routeIs($route)) {
                return $activeClass;
            }
        }

        return '';
    }
}

if (! function_exists('globalSetting')) {
    function globalSetting($key, $form = 'addon')
    {
        try {
            switch ($form) {
                case 'base':
                    $cacheKey = 'base_settings';
                    $settings = Cache::rememberForever($cacheKey, function () {
                        return Setting::pluck('value', 'key')->toArray();
                    });
                    break;

                case 'brand':
                    $cacheKey = 'brand_settings';
                    $settings = Cache::rememberForever($cacheKey, function () {
                        return BrandSetting::pluck('value', 'key')->toArray();
                    });
                    break;

                case 'addon':
                    $cacheKey = 'addon_settings';
                    $settings = Cache::flexible($cacheKey, [3600, 7200], function () {
                        return AddonSetting::pluck('value', 'key')->toArray();
                    });
                    break;

                case 'integration':
                    $cacheKey = 'integration_settings';
                    $settings = Cache::flexible($cacheKey, [3600, 7200], function () {
                        return IntegrationSetting::pluck('value', 'key')->toArray();
                    });
                    break;
            }

            $value = $settings[$key] ?? '';

            // Try to decode JSON
            $decoded = json_decode($value, true);

            if (
                is_array($decoded)
                && isset($decoded['disk'], $decoded['files'])
                && is_array($decoded['files'])
            ) {
                $fileUrls = [];

                foreach ($decoded['files'] as $filePath) {
                    /*
                     * KNOWN LIMITATION - deliberately not routed through
                     * tenantFileUrl() like every other file accessor.
                     *
                     * Storage::url() builds env('APP_URL').'/storage/...'
                     * (config/filesystems.php), i.e. the CENTRAL host on a path
                     * that symlinks to CENTRAL storage - so it cannot address a
                     * tenant's uploaded file at all. It renders broken, and if a
                     * same-named file ever exists centrally it renders the
                     * platform's file on a tenant's page.
                     *
                     * It is NOT switched to route('tenant.file') because that
                     * route requires auth, and the settings this branch serves -
                     * logo, logo_white, favicon, PWA icons - are rendered on the
                     * UNAUTHENTICATED login page, where an <img> would follow a
                     * redirect to the login screen instead of loading.
                     *
                     * Default branding sidesteps this entirely: the seed ships
                     * plain root-relative paths ("/assets/images/brand/...")
                     * which are not {disk,files} JSON, so they never reach this
                     * branch and resolve against whatever host is serving.
                     * Only a tenant who UPLOADS a custom logo hits it.
                     *
                     * Correct fix, when that becomes a real feature: a public
                     * `tenant.branding` route that serves only paths actually
                     * referenced by that tenant's own brand_settings rows -
                     * unauthenticated but enumerable-by-allowlist, never an
                     * arbitrary path. See docs/tenancy-audit.md §12.
                     */
                    $fileUrls[] = Storage::disk($decoded['disk'])->url($filePath);
                }

                return count($fileUrls) === 1 ? $fileUrls[0] : $fileUrls; // Return string or array
            }

            return $value;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (! function_exists('tenantFileUrl')) {
    /**
     * Absolute URL for a stored file, served through the authenticated
     * tenant file route.
     *
     * Previously this was Storage::url() with the request's scheme+host glued
     * on. Two problems: /storage/... is a symlink to the CENTRAL storage root,
     * so it cannot reach a tenant's file at all, and it is served directly by
     * the web server with no authorization - selfies, ID documents and
     * payslips were readable by anyone who could guess a time()+uniqid() name.
     *
     * S3 objects are returned untouched: they are addressed directly and,
     * per the audit, still need signing (tracked separately).
     */
    function tenantFileUrl(string $file, string $disk = 'public'): string
    {
        if ($disk === 's3') {
            return $file;
        }

        return route('tenant.file', ['path' => $file])
            .($disk === 'public' ? '' : '?disk='.urlencode($disk));
    }
}

if (! function_exists('getFilePath')) {
    function getFilePath($json, $fallbackType = 'default')
    {
        // Guard the null case explicitly: most records have no attachment, and
        // passing null to json_decode() is deprecated in PHP 8.1+.
        $data = is_array($json) ? $json : json_decode((string) $json, true);

        if (! is_array($data)) {
            return getFallbackImage($fallbackType);
        }

        $disk = $data['disk'] ?? 'public';

        if (! empty($data['files']) && is_array($data['files'])) {
            return array_map(fn ($file) => tenantFileUrl($file, $disk), $data['files']);
        }

        if (! empty($data['file'])) {
            return tenantFileUrl($data['file'], $disk);
        }

        return getFallbackImage($fallbackType);
    }
}

if (! function_exists('getFallbackImage')) {
    function getFallbackImage($type = 'default')
    {
        return match ($type) {
            'avatar' => asset('assets/images/avatars/default.webp'),
            default => asset('assets/images/avatars/default-fallback-image.png'),
        };
    }
}

if (! function_exists('isModuleActive')) {
    function isModuleActive($moduleName)
    {
        $module = Module::find($moduleName);

        if (! $module) {
            return false;
        }

        return $module->isEnabled();
    }
}

if (! function_exists('hasPermission')) {
    function hasPermission(string $permission, $user = null): bool
    {
        $permissions = getUserPermission($user);

        return in_array($permission, $permissions);
    }
}

if (! function_exists('hasAnyPermission')) {
    function hasAnyPermission(array $permissions, $user = null): bool
    {
        $userPermissions = getUserPermission($user);

        return ! empty(array_intersect($permissions, $userPermissions));
    }
}

if (! function_exists('hasAllPermissions')) {
    function hasAllPermissions(array $permissions, $user = null): bool
    {
        $userPermissions = getUserPermission($user);

        return empty(array_diff($permissions, $userPermissions));
    }
}

if (! function_exists('getUserPermission')) {
    function getUserPermission($user = null): array
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            return [];
        }

        static $cachedPermissions = [];

        if (! isset($cachedPermissions[$user->id])) {
            $permissions = Cache::flexible("user_permissions_{$user->id}", [3600, 7200], function () use ($user) {
                return optional($user->permissions)->permissions ?? [];
            });

            $cachedPermissions[$user->id] = is_array($permissions) ? $permissions : json_decode($permissions ?? '[]', true);
        }

        return $cachedPermissions[$user->id];
    }
}

if (! function_exists('showAmount')) {
    function showAmount($amount)
    {
        $amount = number_format($amount ?? 0, 2);

        return globalSetting('currency_symbol', 'base').' '.$amount;
    }
}

if (! function_exists('placeholder')) {
    /**
     * Render a value, or a dash when there is nothing to render.
     *
     * The convention across this app is a dash: formatTime() and formatDate()
     * already return '-' for null, so displayed nulls should look the same
     * wherever they come from. Use this for anything nullable that reaches a
     * view or an API response, rather than letting it render as an empty cell.
     *
     * Empty strings count as absent - a column stored as '' reads to a user
     * exactly like a null one, and the vendor schema uses both interchangeably.
     * Zero and false do NOT count as absent; a real 0 is information.
     *
     * @param  mixed  $value
     */
    function placeholder($value, string $fallback = '-'): string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $fallback;
        }

        if (is_bool($value)) {
            return $value ? _trans('common.Yes') : _trans('common.No');
        }

        if (is_array($value)) {
            return $value === [] ? $fallback : implode(', ', $value);
        }

        return (string) $value;
    }
}

if (! function_exists('formatTime')) {
    function formatTime($time, $format = null, $timezone = null)
    {
        if (! $time || $time == 'N/A') {
            return '-';
        }

        $tz = $timezone ?? optional(Auth::user())->time_zone ?? config('app.timezone');

        $carbon = Carbon::parse($time)->setTimezone($tz);
        $format = $format ?? globalSetting('time_format', 'base');

        if ($format == 'humanDiff') {
            return $carbon->diffForHumans();
        }

        return $carbon->format($format);
    }
}

if (! function_exists('formatDate')) {
    function formatDate($date, $format = 'd M Y', $timezone = null)
    {
        if (! $date) {
            return '-';
        }

        $tz = $timezone ?? Auth::user()->time_zone ?? config('app.timezone', 'UTC');
        $carbon = Carbon::parse($date)->setTimezone($tz);

        $format = $format ?? globalSetting('date_format', 'base');
        if ($format == 'humanDiff') {
            return $carbon->diffForHumans();
        }

        return $carbon->format($format);
    }
}

if (! function_exists('formatDateTime')) {
    function formatDateTime($dateTime, $format = 'd M Y h:i A', $timezone = null)
    {
        if (! $dateTime) {
            return '-';
        }

        $tz = $timezone ?? Auth::user()->time_zone ?? config('app.timezone', 'UTC');
        $carbon = Carbon::parse($dateTime)->setTimezone($tz);

        $format = $format ?? globalSetting('date_time_format', 'base');

        if ($format === 'humanDiff') {
            return $carbon->diffForHumans();
        }

        return $carbon->format($format);
    }
}

if (! function_exists('rollbackTime')) {
    function rollbackTime($time, $format = null, $timezone = null)
    {
        if (! $time) {
            return '-';
        }

        $tz = $timezone ?? Auth::user()->time_zone ?? config('app.timezone', 'UTC');

        // Parse time as if it's in user's timezone, then convert to UTC
        $carbon = Carbon::parse($time, $tz)->setTimezone('UTC');

        if ($format) {
            return $carbon->format($format);
        }

        return $carbon;
    }
}

if (! function_exists('rollbackDate')) {
    function rollbackDate($date, $format = null, $timezone = null)
    {
        if (! $date) {
            return '-';
        }

        $tz = $timezone ?? Auth::user()->time_zone ?? config('app.timezone', 'UTC');

        // Parse date in user timezone, then convert to UTC
        $carbon = Carbon::parse($date, $tz)->setTimezone('UTC');

        if ($format) {
            return $carbon->format($format);
        }

        return $carbon;
    }
}

if (! function_exists('timeInHourMinutes')) {
    function timeInHourMinutes($time)
    {
        if ($time instanceof \Illuminate\Support\Carbon) {
            $time = $time->format('H:i:s');
        }

        if (! $time || $time === '00:00:00') {
            return '0h 0m';
        }

        [$hours, $minutes, $seconds] = explode(':', $time);

        return (int) $hours.'h '.(int) $minutes.'m';
    }
}

if (! function_exists('calculatePercentage')) {
    function calculatePercentage($part, $total)
    {
        if ($total == 0) {
            return 0;
        }

        return round(($part / $total) * 100);
    }
}

if (! function_exists('attendanceStatus')) {
    function attendanceStatus($status = null): bool
    {
        if (Auth::check()) {
            return Auth::user()->attendanceStatus($status);
        }

        return false;
    }
}

if (! function_exists('getUserAddress')) {
    function getUserAddress($latitude = null, $longitude = null)
    {
        $apiKey = @globalSetting('google_map_key', 'integration');

        if (! $apiKey || ! $latitude || ! $longitude) {
            $location = Location::get(getUserIp());

            return $location ? $location->cityName : null;
        }

        try {
            $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => "{$latitude},{$longitude}",
                'key' => $apiKey,
            ])->json();

            if (! empty($response['results'])) {
                // Find the longest formatted address
                $largestFormattedAddress = collect($response['results'])
                    ->pluck('formatted_address')
                    ->filter()
                    ->sortByDesc(fn ($address) => strlen($address))
                    ->first();

                return $largestFormattedAddress ?? '';
            }
        } catch (Exception $exception) {
            info('Geocode API error: '.$exception->getMessage());
        }
    }
}

if (! function_exists('getUserIp')) {
    function getUserIp()
    {
        $ipAddress = null;

        if (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ipAddress = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
            $ipAddress = $_SERVER['HTTP_X_FORWARDED'];
        } elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
            $ipAddress = $_SERVER['HTTP_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_FORWARDED'])) {
            $ipAddress = $_SERVER['HTTP_FORWARDED'];
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ipAddress = $_SERVER['REMOTE_ADDR'];
        }

        if ($ipAddress == '127.0.0.1') {
            $ipAddress = Http::get('https://api.ipify.org/?format=json')->json()['ip'];
        }

        return $ipAddress;
    }
}

if (! function_exists('getCompanyId')) {
    /**
     * The current tenant's company id.
     *
     * Under database-per-tenant there is exactly one company row per database,
     * so the answer is simply "the company in this database" - resolved from
     * the connection, never from a hostname, a session value or a guess.
     *
     * FAILS CLOSED. The previous implementation resolved an unmatched host to
     * `Company::first()`, which silently served the lowest-id company's data to
     * any request that matched nothing - and because the seeded `subdomain` was
     * NULL, that was every request. There is deliberately no fallback here: a
     * caller with no tenant context is a bug, and it must surface as one.
     *
     * @throws RuntimeException when no tenant is initialised
     */
    function getCompanyId()
    {
        if (! tenancy()->initialized) {
            throw new RuntimeException(
                'getCompanyId() called with no tenant initialised. '
                .'Refusing to guess a company - see docs/tenancy-audit.md §3.4.'
            );
        }

        // Cached per tenant for the life of the process. A queue worker handles
        // many tenants in sequence, so keying by tenant id (rather than a bare
        // static) is what stops one tenant's value leaking into the next job.
        static $cache = [];

        $tenantId = tenant('id');

        return $cache[$tenantId] ??= Company::query()->value('id');
    }
}

if (! function_exists('getBranchId')) {
    /**
     * The current branch within the tenant.
     *
     * Branches remain a real concept inside a tenant, so this still reads the
     * session. What changed is the blast radius: branch ids are now scoped to
     * one database, so the unvalidated `session(['session_branch_id' => $id])`
     * in BranchController can no longer reach another company's branch.
     *
     * The session value is still validated against this tenant's branches, so
     * a stale or hand-crafted id degrades to the user's own branch instead of
     * silently filtering every query by a branch that does not exist.
     */
    function getBranchId()
    {
        $sessionBranchId = (int) Session::get('session_branch_id');

        // NOTE: the query builder, not the Branch model. Branch uses
        // CompanyBranchTrait, whose global scope calls getBranchId() - going
        // through the model here would recurse until the stack blows.
        if ($sessionBranchId && DB::table('branches')->where('id', $sessionBranchId)->exists()) {
            return $sessionBranchId;
        }

        return Auth::user()->branch_id ?? DB::table('branches')->min('id');
    }
}

if (! function_exists('formatTitleCase')) {
    function formatTitleCase($keyWord)
    {
        if (! $keyWord) {
            return '';
        }

        return ucwords(str_replace('_', ' ', strtolower($keyWord)));
    }
}

if (! function_exists('throwException')) {
    function throwException($message, $code = 400)
    {
        throw new DepictableException($message, $code);
    }
}

if (! function_exists('catchHandler')) {
    function catchHandler($exception)
    {
        $statusCode = (int) $exception->getCode();

        if ($statusCode < 100 || $statusCode > 599) {
            $statusCode = 500;
        }

        if ($exception instanceof DepictableException) {
            $exception->report();

            return $exception->render(request());
        }

        $isJson = request()->expectsJson();
        $isDebug = config('app.debug');

        report($exception);

        $message = $isDebug ? $exception->getMessage() : _trans('common.Something went wrong. Please try again later.');

        if ($isJson) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $statusCode);
        }

        return redirect()->back()->with('error', $message);
    }
}

if (! function_exists('notification')) {
    function notification()
    {
        return app('notification');
    }
}

if (! function_exists('sendMail')) {
    function sendMail()
    {
        return app(MailService::class);
    }
}

if (! function_exists('successResponse')) {
    function successResponse(string $message, $data = null, int $statusCode = Response::HTTP_OK)
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        return response()->json($response, $statusCode);
    }
}

if (! function_exists('errorResponse')) {
    function errorResponse(string $message, $errors = null, int $statusCode = Response::HTTP_BAD_REQUEST)
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }
}

if (! function_exists('_trans')) {
    function _trans($value)
    {
        try {
            $local = app()->getLocale();

            $langPath = base_path("lang/{$local}/");
            if (! file_exists($langPath)) {
                mkdir($langPath, 0777, true);
            }

            // Determine file name and translation key
            if (str_contains($value, '.')) {
                [$file_name, $trans_key] = explode('.', $value, 2);
                $file_path = $langPath.$file_name.'.json';
            } else {
                $trans_key = $value;
                $file_path = $langPath.$local.'.json';
            }

            // Ensure the JSON file exists
            if (! file_exists($file_path)) {
                file_put_contents($file_path, json_encode(new stdClass, JSON_PRETTY_PRINT));
            }

            // Load existing translations
            $file_data = json_decode(file_get_contents($file_path), true);
            if (! is_array($file_data)) {
                $file_data = [];
            }

            // If key exists, do nothing (don't overwrite or duplicate)
            if (! array_key_exists($trans_key, $file_data)) {
                $file_data[$trans_key] = $trans_key;

                file_put_contents(
                    $file_path,
                    json_encode($file_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                );
            }

            return $file_data[$trans_key] ?? $value;
        } catch (Exception $exception) {
            return $value;
        }
    }
}

if (! function_exists('formatToHoursMinutes')) {
    function formatToHoursMinutes(string $time): string
    {
        [$h, $m, $s] = array_pad(explode(':', $time), 3, 0);

        return (int) $h.'h '.(int) $m.'m';
    }
}

if (! function_exists('isRTL')) {
    function isRTL()
    {
        $rtlLanguages = ['ar', 'he', 'fa', 'ur', 'ps', 'ckb', 'sd', 'ug', 'dv', 'yi'];

        return in_array(app()->getLocale(), $rtlLanguages);
    }
}

if (! function_exists('isEnabledSelfieBaseAttendance')) {
    function isEnabledSelfieBaseAttendance()
    {
        $methods = Auth::user()->attendanceConfig->attendance_method ?? [];

        return isModuleActive('SelfieBasedAttendance') && in_array('selfie_based_attendance', $methods ?? []);
    }
}

if (! function_exists('isSecureConn')) {
    function isSecureConn()
    {
        return request()->isSecure() || parse_url(config('app.url'), PHP_URL_SCHEME) == 'https';
    }
}
