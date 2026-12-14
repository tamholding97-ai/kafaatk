<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Device registration for push. MOBILE API, tenant-scoped.
 *
 * Rows land in the CURRENT tenant's `user_devices` table, because the route
 * carries the `tenant` middleware group. That is deliberate and load-bearing:
 * the platform shares one Firebase project, so a token is a bearer capability to
 * reach a handset with no notion of which workspace owns it. Keeping tokens in
 * each tenant's own database is what makes "notify user 5" unambiguous when
 * every workspace has a user 5.
 */
class DeviceTokenController extends Controller
{
    /**
     * Register or refresh this device's token.
     *
     * Idempotent: the app calls it on every launch and on every token refresh,
     * so it must be safe to call repeatedly with the same value.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'token' => ['required', 'string', 'max:512'],
                'platform' => ['nullable', 'string', 'in:android,ios'],
                'app_version' => ['nullable', 'string', 'max:32'],
            ]);

            /*
             * Upsert on the TOKEN, overwriting user_id - not on (user, token).
             *
             * A shared handset that logs out and back in as a colleague keeps
             * the same FCM token. Keying on the user would leave the previous
             * employee's row in place, and the next notification for them would
             * be delivered to a device their colleague is now holding.
             */
            DB::table('user_devices')->updateOrInsert(
                ['token' => $data['token']],
                [
                    'user_id' => Auth::id(),
                    'platform' => $data['platform'] ?? null,
                    'app_version' => $data['app_version'] ?? null,
                    'last_seen_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            return successResponse(_trans('common.Device registered.'));
        } catch (Throwable $e) {
            return catchHandler($e);
        }
    }

    /**
     * Unregister on logout, or when the workspace is switched.
     *
     * Called by the app BEFORE it clears the session. Without it, a device that
     * signs out keeps receiving that employee's notifications - and after a
     * "switch company" it would keep receiving the previous workspace's.
     */
    public function destroy(Request $request)
    {
        try {
            $data = $request->validate([
                'token' => ['required', 'string', 'max:512'],
            ]);

            /*
             * Scoped to the authenticated user as well as the token, so one
             * employee cannot unregister another's device by submitting a token
             * they happen to have observed.
             */
            DB::table('user_devices')
                ->where('token', $data['token'])
                ->where('user_id', Auth::id())
                ->delete();

            return successResponse(_trans('common.Device unregistered.'));
        } catch (Throwable $e) {
            return catchHandler($e);
        }
    }
}
