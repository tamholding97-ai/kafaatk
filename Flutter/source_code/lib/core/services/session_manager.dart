import 'package:shared_preferences/shared_preferences.dart';

import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/services/push_notification_service.dart';
import 'package:on_hrm/core/providers/notification_settings/push_category_provider.dart';

/// The one place a session ends.
///
/// Logout previously happened in four places, each removing the SAME FOUR keys
/// (token, avatar, name, email) out of the eighteen this app persists:
///
///   settings_provider.logout()          - the success path
///   settings_provider.logout()          - the catch branch
///   settings_provider.deleteAccount()   -
///   auth_error_handler._clearSession()  - the 401 path
///
/// Everything else survived: the user's timezone (which then mis-stamped the
/// NEXT person's punches), the notification toggles, an in-flight break timer
/// that would fire reminders during someone else's session, and the auth token
/// in Dio's live client.
///
/// Keys are classified deliberately below, because "clear everything" is wrong
/// too - wiping the user's language and theme on logout is hostile, and
/// discarding the trusted-time anchor would force a fresh NTP sync before the
/// next punch could be trusted.
class SessionManager {
  SessionManager._();

  /// Belongs to the PERSON. Cleared when a session ends.
  static const List<String> _userScopedKeys = <String>[
    // Written through the SharedPref wrapper.
    'keyAuthToken',
    'keyUserAvatar',
    'keyUserName',
    'keyUserEmail',
    'keyUserTimeZone',
    'keyUserTimeZoneOffsetMinutes',
    'keyHasSeenCheckInTooltip',

    // Written directly against SharedPreferences, which is exactly why the
    // old four-key logout never touched them.
    'break_reminders_enabled',
    'check_in_reminder_enabled',
    'check_out_reminder_enabled',

    // In-flight break timer. Left behind, these fire "time to check out"
    // notifications at the next person to use the device.
    'break_start_time',
    'notified_15min',
    'notified_30min',
    'notified_60min',
    'needs_notification_reschedule',
  ];

  /// Belongs to the DEVICE. Deliberately preserved across logout.
  ///
  /// Listed explicitly rather than implied, so a future key is a conscious
  /// decision rather than an accident of whichever list it was added to.
  static const List<String> deviceScopedKeys = <String>[
    'app_locale',
    'app_theme_mode',
    // Monotonic anti-clock-tamper anchor. Not user data, and dropping it would
    // make the next punch untrusted until NTP resyncs.
    'trusted_time_anchor',
    // The workspace binding. Kept so the next employee at a shared device does
    // not have to rescan the company QR; cleared only by switchWorkspace().
    'tenant_subdomain',
  ];

  /// Ends the signed-in session, keeping the workspace binding.
  ///
  /// Call this from EVERY logout path - manual logout, account deletion, and
  /// the 401 handler - so the paths cannot drift apart again.
  ///
  /// [notifyServer] MUST be false when the teardown was caused by a 401. See
  /// the comment on the unregister call below: on that path the bearer token is
  /// already dead by definition, so the request is guaranteed to 401 and, until
  /// this parameter existed, that 401 re-entered this method and looped forever.
  static Future<void> endSession({bool notifyServer = true}) async {
    /*
     * FIRST, before anything is cleared - but ONLY on a deliberate logout.
     *
     * Unregistering needs the bearer token and the workspace base URL that the
     * lines below are about to wipe. Do it afterwards and the request has
     * nothing to authenticate with and nowhere to go - so the token stays on
     * the server and this handset keeps receiving the departing employee's
     * notifications. On a shared device that means one person's approvals and
     * payslip alerts arriving for whoever picks it up next.
     *
     * When the teardown was triggered BY a 401, however, the token is already
     * invalid - that is what the 401 meant. The unregister call then 401s too,
     * which re-entered AuthErrorHandler.handleUnauthorized(), which called this
     * method again, forever. It produced 333 DELETE /device-token calls in one
     * day and locked a real employee out of the app: every login was wiped by
     * the cascade still running from the previous one, so the app appeared to
     * log itself out immediately and repeatedly.
     *
     * The server prunes tokens that FCM reports as UNREGISTERED, so skipping
     * this on the 401 path degrades cleanly rather than leaking notifications
     * indefinitely.
     */
    if (notifyServer) {
      await PushNotificationService.unregister();
    }

    // Server-side push preferences belong to the PERSON. Held in memory, so
    // without this the next employee at a shared device briefly sees their
    // colleague's switches before the reload replaces them.
    PushCategoryProvider.clearAll();

    final prefs = await SharedPreferences.getInstance();

    for (final key in _userScopedKeys) {
      await prefs.remove(key);
    }

    // Forget who was signed in. The offline queues are namespaced by
    // tenant+user, so this alone makes the previous employee's pending punches
    // unreachable by the next session.
    await TenantStore.clearUser();

    // Drop the live HTTP client: it holds the previous session's base URL and
    // its interceptor would otherwise attach a token that is no longer valid.
    ApiConfig.resetDio();
  }

  /// Ends the session AND unbinds the workspace - "switch company".
  ///
  /// After this the app is back to the QR gate. The previous workspace's
  /// queued punches remain on disk under their own scoped filenames and are
  /// unreachable: they belong to a tenant/user pair that is no longer current.
  static Future<void> switchWorkspace() async {
    await endSession();
    await TenantStore.clearTenant();
    ApiConfig.resetDio();
  }

  /// True when a usable session exists: a bound workspace AND a token.
  ///
  /// Both halves matter. A token with no workspace has nowhere to authenticate
  /// against; a workspace with no token is the normal pre-login state.
  static Future<bool> hasActiveSession() async {
    if (!TenantStore.hasTenant) return false;

    final token = await SharedPref.getValue(SharedPref.keyAuthToken);

    return token != null && token.isNotEmpty;
  }
}
