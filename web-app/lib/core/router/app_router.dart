import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/page/attendance_report/attendance_report.dart';
import 'package:on_hrm/page/auth/login/view/login_screen.dart';
import 'package:on_hrm/page/bottom_nav/view/bottom_navigation_bar.dart';
import 'package:on_hrm/page/communication_screen/chat_list.dart';
import 'package:on_hrm/page/communication_screen/conversation_page.dart';
import 'package:on_hrm/page/content_pages/view/privacy_policy_screen.dart';
import 'package:on_hrm/page/content_pages/view/support_screen.dart';
import 'package:on_hrm/page/content_pages/view/terms_and_condition_screen.dart';
import 'package:on_hrm/page/employee_directory/employee_directory_details/view/employee_directory_details.dart';
import 'package:on_hrm/page/employee_directory/employee_directory_list/view/employee_directory.dart';
import 'package:on_hrm/page/home/view/home_screen.dart';
import 'package:on_hrm/page/leave_request/leave_request.dart';
import 'package:on_hrm/page/leave_summary/leave_summary.dart';
import 'package:on_hrm/page/notification/view/notification_page.dart';
import 'package:on_hrm/page/notification_details/notification_details.dart';
import 'package:on_hrm/page/offline/offline_attendance_screen.dart';
import 'package:on_hrm/page/offline/offline_break_screen.dart';
import 'package:on_hrm/page/profile/view/profile_page.dart';
import 'package:on_hrm/page/settings_screen/settings_page.dart';
import 'package:on_hrm/page/splash/view/splash.dart';
import 'package:on_hrm/page/suspended/workspace_suspended_screen.dart';
import 'package:on_hrm/page/tenant_gate/view/tenant_gate_screen.dart';
import 'package:on_hrm/page/welcome/view/welcome_screen.dart';

import 'routes.dart';

/// The app's URL router.
///
/// Replaces imperative `FlutterQuickNav.push(context, SomeScreen())`. On a
/// phone that difference is invisible; in a browser it is the difference
/// between a usable app and one where the URL never changes, Back exits the
/// app, a reload dumps you at the splash screen, and no screen can be linked
/// to or bookmarked.
///
/// Shape:
///   * the four nav destinations live in a StatefulShellRoute, so each keeps
///     its own navigation stack and switching tabs does not reset the others;
///   * everything else is pushed over that shell, so the rail/bar stays put;
///   * screens that take an object argument accept it via `extra` and fall
///     back to their list screen when it is absent - which is what happens on
///     a reload or a shared link, since an object cannot survive a URL.
final GlobalKey<NavigatorState> rootNavigatorKey =
    GlobalKey<NavigatorState>(debugLabel: 'root');

GoRouter createAppRouter() {
  return GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: AppRoute.splash,
    debugLogDiagnostics: false,
    redirect: _guard,
    routes: [
      GoRoute(
        path: AppRoute.splash,
        builder: (context, state) => const SplashPage(),
      ),
      GoRoute(
        path: AppRoute.gate,
        builder: (context, state) => const TenantGateScreen(),
      ),
      GoRoute(
        path: AppRoute.welcome,
        builder: (context, state) => const WelcomeScreen(),
      ),
      GoRoute(
        path: AppRoute.login,
        builder: (context, state) => const LoginScreen(),
      ),
      GoRoute(
        path: AppRoute.suspended,
        builder: (context, state) => const WorkspaceSuspendedScreen(),
      ),

      // The four nav destinations.
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) =>
            AppNavigationShell(navigationShell: navigationShell),
        branches: [
          StatefulShellBranch(routes: [
            GoRoute(
              path: AppRoute.home,
              builder: (context, state) => const HomeScreen(),
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: AppRoute.directory,
              builder: (context, state) => const EmployeeDirectory(),
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: AppRoute.settings,
              builder: (context, state) => const SettingsPage(),
            ),
          ]),
          StatefulShellBranch(routes: [
            GoRoute(
              path: AppRoute.profile,
              builder: (context, state) => const ProfilePage(),
            ),
          ]),
        ],
      ),

      GoRoute(
        path: AppRoute.leaveRequest,
        builder: (context, state) => const LeaveRequest(),
      ),
      GoRoute(
        path: AppRoute.leaveSummary,
        builder: (context, state) => const LeaveSummary(),
      ),
      GoRoute(
        path: AppRoute.attendanceReport,
        builder: (context, state) => const AttendanceReport(),
      ),
      GoRoute(
        path: AppRoute.notifications,
        builder: (context, state) => const NotificationPage(),
      ),
      GoRoute(
        path: AppRoute.notificationDetails,
        // `extra` cannot survive a reload or a shared link, so fall back to
        // the list rather than crashing on a null.
        redirect: (context, state) =>
            state.extra == null ? AppRoute.notifications : null,
        builder: (context, state) =>
            NotificationDetails(notification: state.extra as dynamic),
      ),
      GoRoute(
        path: AppRoute.directoryDetails,
        redirect: (context, state) =>
            state.extra == null ? AppRoute.directory : null,
        builder: (context, state) =>
            EmployeeDirectoryDetails(employeeDirectory: state.extra as dynamic),
      ),
      GoRoute(
        path: AppRoute.offlineAttendance,
        builder: (context, state) => const OfflineAttendanceScreen(),
      ),
      GoRoute(
        path: AppRoute.offlineBreak,
        builder: (context, state) => const OfflineBreakScreen(),
      ),
      GoRoute(
        path: AppRoute.privacy,
        builder: (context, state) => const PrivacyPolicyScreen(),
      ),
      GoRoute(
        path: AppRoute.terms,
        builder: (context, state) => const TermsAndConditionScreen(),
      ),
      GoRoute(
        path: AppRoute.support,
        builder: (context, state) => const SupportScreen(),
      ),
      GoRoute(
        path: AppRoute.chat,
        builder: (context, state) => const ChatList(),
      ),
      GoRoute(
        path: AppRoute.conversation,
        redirect: (context, state) =>
            state.extra == null ? AppRoute.chat : null,
        builder: (context, state) {
          final args = state.extra as Map<String, dynamic>;
          return ConversationPage(
            senderName: args['senderName'] as String?,
            receiverName: args['receiverName'] as String?,
            activity: args['activity'] as String?,
          );
        },
      ),
    ],
    errorBuilder: (context, state) => _RouteNotFound(location: state.uri.path),
  );
}

/// Keeps an unbound installation out of the authenticated app.
///
/// Deliberately narrow. The full bootstrap - loading the persisted workspace,
/// checking the token, migrating legacy queues - is async and lives in
/// SplashPage, and a redirect runs synchronously. Guarding everything here
/// would race that bootstrap and bounce a signed-in user to the gate on every
/// cold start. So this only catches the case it can answer synchronously:
/// somebody typing or bookmarking an in-app URL with no workspace bound.
String? _guard(BuildContext context, GoRouterState state) {
  final path = state.uri.path;

  const alwaysAllowed = {
    AppRoute.splash,
    AppRoute.gate,
    AppRoute.welcome,
    AppRoute.login,
    AppRoute.suspended,
  };

  if (alwaysAllowed.contains(path)) return null;

  if (!TenantStore.hasTenant) return AppRoute.gate;

  return null;
}

class _RouteNotFound extends StatelessWidget {
  const _RouteNotFound({required this.location});

  final String location;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.explore_off_outlined, size: 56),
              const SizedBox(height: 16),
              Text(
                'This page does not exist',
                style: Theme.of(context).textTheme.titleMedium,
              ),
              const SizedBox(height: 8),
              Text(
                location,
                style: Theme.of(context).textTheme.bodySmall,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 24),
              FilledButton(
                onPressed: () => context.go(AppRoute.home),
                child: const Text('Go to home'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
