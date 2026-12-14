import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:on_hrm/configs/api_configs.dart';
import 'package:on_hrm/core/tenant/workspace_code.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/services/session_manager.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/data/local/legacy_queue_migration.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:on_hrm/core/providers/offline/offline_break_provider.dart';
import 'package:on_hrm/core/providers/notification_settings/notification_settings_provider.dart';
import 'package:on_hrm/core/services/trusted_time_service.dart';
import 'package:on_hrm/core/services/attendance_notification_service.dart';
import 'package:go_router/go_router.dart';
import 'package:on_hrm/core/router/routes.dart';

class SplashProvider extends ChangeNotifier {
  bool _isLoading = true;
  bool get isLoading => _isLoading;

  String _loadingMessage = 'Loading...';
  String get loadingMessage => _loadingMessage;

  Future<void> initialize(BuildContext context) async {
    _isLoading = true;
    _loadingMessage = 'Initializing Services...';
    notifyListeners();

    // 0. Load the workspace binding FIRST.
    //
    // Everything below depends on it: the API base URL, and the scoped
    // filenames the offline queues live under. Loading it late would let the
    // first API call go out against the fallback host.
    await TenantStore.load();

    // Park any pre-scoping queue file before the offline providers look for
    // one. Those records carry no owner, so they must never be synced under
    // whoever happens to install this update.
    await LegacyQueueMigration.quarantine();

    // 1. Initialize core services safely (prevent app crash on startup)
    try {
      // Offline providers, but ONLY for a signed-in session.
      //
      // This used to run unconditionally on every cold start - before the auth
      // check below - and OfflineModeProvider.initialize() arms a delayed sync
      // plus a connectivity listener. So a device with queued punches began
      // flushing them before the app knew who, if anyone, was signed in; they
      // went out under whatever token was left on disk. Ownership is enforced
      // at sync time as well, but the queue should never be armed this early
      // in the first place.
      // Resolve the session BEFORE testing context.mounted: awaiting after the
      // check reopens the gap it exists to close.
      final bool hasSession = await SessionManager.hasActiveSession();

      if (context.mounted && hasSession) {
        _loadingMessage = 'Initializing Offline Mode...';
        notifyListeners();
        await context.read<OfflineModeProvider>().initialize().catchError((e) {
          debugPrint("⚠️ OfflineModeProvider init failed: $e");
        });

        await context.read<OfflineBreakProvider>().initialize().catchError((e) {
          debugPrint("⚠️ OfflineBreakProvider init failed: $e");
        });
      }

      // Notification Settings
      if (context.mounted) {
        await context
            .read<NotificationSettingsProvider>()
            .initialize()
            .catchError((e) {
              debugPrint("⚠️ NotificationSettingsProvider init failed: $e");
            });
      }

      // Trusted Time (NTP) - Fire and forget, don't block too long
      _loadingMessage = 'Syncing Time...';
      notifyListeners();
      TrustedTimeService().sync().catchError((e) {
        debugPrint("⚠️ TrustedTimeService sync failed: $e");
      });

      // Attendance Notifications
      AttendanceNotificationService().initialize().catchError((e) {
        debugPrint("⚠️ AttendanceNotificationService init failed: $e");
      });
    } catch (e) {
      debugPrint("❌ Critical Initialization Error: $e");
      // Continue anyway, don't block the user
    }

    // Show splash screen for at least a moment to let users read status
    await Future.delayed(const Duration(seconds: 1));

    _loadingMessage = 'Checking authentication...';
    notifyListeners();

    // Check authentication status
    try {
      var token = await SharedPref.getValue(SharedPref.keyAuthToken);

      _isLoading = false;
      notifyListeners();

      // On web, the workspace can arrive in the URL, which spares the
      // employee the gate entirely.
      await _bindWorkspaceFromUrl();

      // Navigate based on workspace binding first, then authentication.
      if (context.mounted) {
        if (!TenantStore.hasTenant) {
          /*
           * No workspace yet, so there is no server to talk to: one published
           * build serves every customer and the API host is derived from the
           * workspace label. The gate has to come BEFORE the login form -
           * showing login first would collect an email and password with
           * nowhere to send them.
           */
          context.go(AppRoute.gate);
        } else if (token != null && token.toString().isNotEmpty) {
          // Bound and signed in, go to home
          context.go(AppRoute.home);
        } else {
          // Bound but not signed in, go to welcome screen
          context.go(AppRoute.welcome);
        }
      }
    } catch (e) {
      debugPrint('Splash error: $e');
      _isLoading = false;
      notifyListeners();

      // On error, navigate to welcome screen
      if (context.mounted) {
        context.go(AppRoute.welcome);
      }
    }
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }

  /// Binds the workspace from `?w=<label>` on web.
  ///
  /// Without this, the first thing a browser user sees is a camera-permission
  /// prompt for a QR scanner - on a desktop, to scan a code they were probably
  /// emailed as a link. The employer can now send one URL
  /// (`https://app.kafaatk.com/?w=acme`) and the gate never appears.
  ///
  /// This is NOT a weaker path than the QR. The URL contributes only a label:
  /// WorkspaceCode.parse validates it against the same
  /// `^[a-z][a-z0-9_]{1,39}$` rule the server uses, and TenantStore.baseUrlFor
  /// still rebuilds the host from the compiled-in root domain - so `?w=` can
  /// no more redirect the app off-domain than a forged sticker can.
  ///
  /// Only fills a vacancy: an installation already bound to a workspace is
  /// left alone, so a stray link cannot silently move a signed-in employee to
  /// a different company.
  Future<void> _bindWorkspaceFromUrl() async {
    if (!kIsWeb || TenantStore.hasTenant) return;

    final label = WorkspaceCode.parse(Uri.base.queryParameters['w']);
    if (label == null) return;

    if (await TenantStore.setTenant(label)) {
      // baseUrl is frozen into Dio's BaseOptions when it is first built.
      ApiConfig.resetDio();
    }
  }
}
