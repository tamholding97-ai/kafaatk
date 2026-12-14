import 'package:flutter/material.dart';
import 'package:flutter_quick_nav/flutter_quick_nav.dart';
import 'package:on_hrm/data/local/shared_pref.dart';
import 'package:on_hrm/core/services/session_manager.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/data/local/legacy_queue_migration.dart';
import 'package:on_hrm/page/bottom_nav/view/bottom_navigation_bar.dart';
import 'package:on_hrm/page/tenant_gate/view/tenant_gate_screen.dart';
import 'package:on_hrm/page/welcome/view/welcome_screen.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:on_hrm/core/providers/offline/offline_break_provider.dart';
import 'package:on_hrm/core/providers/notification_settings/notification_settings_provider.dart';
import 'package:on_hrm/core/services/trusted_time_service.dart';
import 'package:on_hrm/core/services/attendance_notification_service.dart';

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
          FlutterQuickNav.pushAndRemoveUntil(context, const TenantGateScreen());
        } else if (token != null && token.toString().isNotEmpty) {
          // Bound and signed in, go to home
          FlutterQuickNav.pushAndRemoveUntil(
            context,
            const CustomBottomNavigationBar(),
          );
        } else {
          // Bound but not signed in, go to welcome screen
          FlutterQuickNav.pushAndRemoveUntil(context, const WelcomeScreen());
        }
      }
    } catch (e) {
      debugPrint('Splash error: $e');
      _isLoading = false;
      notifyListeners();

      // On error, navigate to welcome screen
      if (context.mounted) {
        FlutterQuickNav.pushAndRemoveUntil(context, const WelcomeScreen());
      }
    }
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
