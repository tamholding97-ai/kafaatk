/// Every addressable location in the app, in one place.
///
/// Named constants rather than string literals at call sites: a typo in a
/// `context.go('/setttings')` is a runtime 404 that only shows up when someone
/// taps that particular button.
class AppRoute {
  const AppRoute._();

  static const String splash = '/';
  static const String gate = '/workspace';
  static const String welcome = '/welcome';
  static const String login = '/login';
  static const String suspended = '/suspended';

  // Shell branches - the four bottom-nav / rail destinations.
  static const String home = '/home';
  static const String directory = '/directory';
  static const String settings = '/settings';
  static const String profile = '/profile';

  // Pushed over the shell.
  static const String directoryDetails = '/directory/details';
  static const String leaveRequest = '/leave';
  static const String leaveSummary = '/leave-summary';
  static const String attendanceReport = '/attendance-report';
  static const String notifications = '/notifications';
  static const String notificationDetails = '/notifications/details';
  static const String offlineAttendance = '/offline/attendance';
  static const String offlineBreak = '/offline/break';
  static const String privacy = '/privacy-policy';
  static const String terms = '/terms';
  static const String support = '/support';
  static const String chat = '/chat';
  static const String conversation = '/chat/conversation';

  /// The four shell branches, in nav order.
  static const List<String> branches = [home, directory, settings, profile];
}
