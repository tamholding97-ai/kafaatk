import 'package:flutter/foundation.dart';
import 'package:on_hrm/configs/api_configs.dart';

/// Which categories of push notification this employee wants.
///
/// Distinct from NotificationSettingsProvider, which controls the LOCAL
/// attendance alarms the phone schedules for itself. These are server-side:
/// the decision to send has to be made before the push leaves, because
/// filtering on the device is too late - the handset has already buzzed.
///
/// State of record lives on the server, not in SharedPreferences. A preference
/// kept only on the device would be lost on reinstall and would not be visible
/// to the thing actually deciding whether to send.
class PushCategoryProvider extends ChangeNotifier {
  /// The live instance, so SessionManager can clear it on logout.
  ///
  /// SessionManager is static and has no BuildContext, which is the same reason
  /// AuthErrorHandler and PushNotificationService hold a static navigatorKey.
  /// Registering here keeps "everything a session owns is cleared in one place"
  /// true, which is the whole point of that class.
  static PushCategoryProvider? _instance;

  PushCategoryProvider() {
    _instance = this;
  }

  /// Called by SessionManager.endSession().
  static void clearAll() => _instance?.clear();

  /// category -> enabled. Empty until loaded.
  Map<String, bool> _categories = {};
  bool _isLoading = false;
  String? _error;

  Map<String, bool> get categories => _categories;
  bool get isLoading => _isLoading;
  String? get error => _error;
  bool get isLoaded => _categories.isNotEmpty;

  /// Human labels. Kept beside the keys so a category the server adds later
  /// still renders - with its raw name rather than not at all.
  static const Map<String, String> labels = {
    'approvals': 'Approvals',
    'announcements': 'Announcements',
    'attendance': 'Attendance',
    'records': 'My records',
    'support': 'Support & appointments',
  };

  static const Map<String, String> descriptions = {
    'approvals': 'Leave, expenses, documents and other requests',
    'announcements': 'Notices, bulletins and holidays',
    'attendance': 'Shift changes and automatic check-outs',
    'records': 'Performance, leave balance and awards',
    'support': 'Ticket replies and appointments',
  };

  Future<void> load() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final dio = ApiConfig.getDio();
      final response = await dio?.get('/notification-preferences');

      final data = response?.data?['data'];

      if (data is Map) {
        _categories = data.map((k, v) => MapEntry(k.toString(), v == true));
      }
    } catch (e) {
      _error = 'Could not load notification settings';
      debugPrint('Push categories load failed: $e');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Toggle a category.
  ///
  /// Optimistic: the switch moves immediately and reverts if the server
  /// refuses. A switch that visibly lags on every tap feels broken even when
  /// it is working.
  Future<void> toggle(String category, bool enabled) async {
    final previous = _categories[category] ?? true;

    _categories[category] = enabled;
    notifyListeners();

    try {
      final dio = ApiConfig.getDio();
      await dio?.post(
        '/notification-preferences',
        data: {'category': category, 'enabled': enabled},
      );
    } catch (e) {
      _categories[category] = previous;
      _error = 'Could not save that change';
      notifyListeners();
      debugPrint('Push category toggle failed: $e');
    }
  }

  /// Cleared on logout so the next person at a shared device does not briefly
  /// see their colleague's settings.
  void clear() {
    _categories = {};
    _error = null;
    notifyListeners();
  }
}
