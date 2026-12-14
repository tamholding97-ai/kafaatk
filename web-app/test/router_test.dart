// Runs on the VM and in Chrome.
import 'package:flutter_test/flutter_test.dart';
import 'package:on_hrm/core/router/routes.dart';

/// The URL contract.
///
/// These are the strings that end up in a user's address bar and in links they
/// send each other, so a rename is a breaking change - worth a test that fails
/// loudly rather than a silent 404 discovered by a customer.
void main() {
  group('route table', () {
    test('every route is an absolute path', () {
      for (final r in _all) {
        expect(r.startsWith('/'), isTrue, reason: '$r must start with /');
      }
    });

    test('routes are unique', () {
      expect(_all.toSet().length, _all.length,
          reason: 'two routes share a path');
    });

    test('no trailing slashes', () {
      for (final r in _all) {
        if (r == AppRoute.splash) continue;
        expect(r.endsWith('/'), isFalse, reason: '$r has a trailing slash');
      }
    });

    test('no accidental spaces or uppercase', () {
      for (final r in _all) {
        expect(r, equals(r.toLowerCase()), reason: '$r is not lowercase');
        expect(r.contains(' '), isFalse, reason: '$r contains a space');
      }
    });

    test('the four nav destinations are the shell branches', () {
      expect(AppRoute.branches, [
        AppRoute.home,
        AppRoute.directory,
        AppRoute.settings,
        AppRoute.profile,
      ]);
      // The shell has four branches; the rail and the bottom bar both render
      // one item per branch, so a mismatch is an index-out-of-range at runtime.
      expect(AppRoute.branches.length, 4);
    });

    test('detail routes sit under their list route', () {
      // Keeps Back behaviour and breadcrumbs sane, and means a stray
      // /directory/whatever still resolves under the directory branch.
      expect(AppRoute.directoryDetails.startsWith(AppRoute.directory), isTrue);
      expect(
        AppRoute.notificationDetails.startsWith(AppRoute.notifications),
        isTrue,
      );
      expect(AppRoute.conversation.startsWith(AppRoute.chat), isTrue);
    });

    test('splash is the root', () {
      expect(AppRoute.splash, '/');
    });
  });
}

const List<String> _all = [
  AppRoute.splash,
  AppRoute.gate,
  AppRoute.welcome,
  AppRoute.login,
  AppRoute.suspended,
  AppRoute.home,
  AppRoute.directory,
  AppRoute.settings,
  AppRoute.profile,
  AppRoute.directoryDetails,
  AppRoute.leaveRequest,
  AppRoute.leaveSummary,
  AppRoute.attendanceReport,
  AppRoute.notifications,
  AppRoute.notificationDetails,
  AppRoute.offlineAttendance,
  AppRoute.offlineBreak,
  AppRoute.privacy,
  AppRoute.terms,
  AppRoute.support,
  AppRoute.chat,
  AppRoute.conversation,
];
