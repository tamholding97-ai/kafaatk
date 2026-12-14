import 'package:shared_preferences/shared_preferences.dart';

import 'package:on_hrm/core/constants/app_constants.dart';

/// Which workspace (tenant) this installation is bound to, and which employee
/// is signed in.
///
/// Everything tenant-scoped in the app reads from here: the API base URL, the
/// offline queue filenames, and the session-clearing logic. Keeping it in one
/// place is what makes "switch company" a single, auditable operation instead
/// of a scatter of half-cleared keys.
///
/// SECURITY: the QR code carries only the subdomain LABEL ("acme"), never a
/// full URL. The host is reconstructed against a pinned root domain, so a
/// forged or tampered QR cannot point the app - and the user's password - at
/// an attacker-controlled server. See [isValidSubdomain] and [baseUrlFor].
class TenantStore {
  TenantStore._();

  static const String _keySubdomain = 'tenant_subdomain';
  static const String _keyUserId = 'tenant_user_id';

  /// Cached so synchronous callers (Dio's BaseOptions) do not need to await.
  static String? _subdomain;
  static int? _userId;

  /// Same rules as the server's App\Rules\AvailableSubdomain: lowercase, starts
  /// with a letter, 2-40 chars of [a-z0-9_]. Anything else is refused before it
  /// can reach a URL.
  static final RegExp _subdomainPattern = RegExp(r'^[a-z][a-z0-9_]{1,39}$');

  static bool isValidSubdomain(String? value) {
    if (value == null) return false;
    return _subdomainPattern.hasMatch(value);
  }

  static String? get subdomain => _subdomain;

  static int? get userId => _userId;

  static bool get hasTenant => isValidSubdomain(_subdomain);

  /// Loads the persisted tenant. Call once during bootstrap, before the first
  /// API call.
  static Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    final stored = prefs.getString(_keySubdomain);

    // Re-validate on read. A value that fails today's rules (downgraded app,
    // edited prefs on a rooted device) is discarded rather than trusted.
    _subdomain = isValidSubdomain(stored) ? stored : null;
    _userId = prefs.getInt(_keyUserId);
  }

  /// Binds this installation to a workspace. Returns false if the subdomain is
  /// not acceptable, in which case nothing is stored.
  static Future<bool> setTenant(String subdomain) async {
    final normalised = subdomain.trim().toLowerCase();

    if (!isValidSubdomain(normalised)) return false;

    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keySubdomain, normalised);
    _subdomain = normalised;

    return true;
  }

  /// Records who is signed in, so offline records can be attributed and later
  /// refused if a different person signs in. The server sends `id` at login;
  /// it used to be discarded, which is why queued punches had no owner.
  static Future<void> setUserId(int? id) async {
    final prefs = await SharedPreferences.getInstance();

    if (id == null) {
      await prefs.remove(_keyUserId);
    } else {
      await prefs.setInt(_keyUserId, id);
    }

    _userId = id;
  }

  /// Clears the signed-in employee but KEEPS the workspace binding - the normal
  /// logout case, where the next person at this device belongs to the same
  /// company and should not have to rescan the QR.
  static Future<void> clearUser() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_keyUserId);
    _userId = null;
  }

  /// Unbinds the workspace entirely - "switch company". Callers MUST also clear
  /// the offline queues and session state; see SessionManager.
  static Future<void> clearTenant() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_keySubdomain);
    await prefs.remove(_keyUserId);
    _subdomain = null;
    _userId = null;
  }

  /// The API base URL for the bound workspace.
  ///
  /// Built from the PINNED root domain, never from anything scanned or typed.
  static String? get apiBaseUrl => hasTenant ? baseUrlFor(_subdomain!) : null;

  static String baseUrlFor(String subdomain) =>
      'https://$subdomain.${AppConstants.rootDomain}/api/v1';

  /// Namespace for on-device data, so one workspace/employee can never read or
  /// sync another's. Used for the offline attendance and break queues.
  static String scopeKey() => '${_subdomain ?? 'none'}_${_userId ?? 'anon'}';
}
