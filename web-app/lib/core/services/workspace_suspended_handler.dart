import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import '../../page/suspended/workspace_suspended_screen.dart';

/// Handles a workspace whose subscription has lapsed (HTTP 402).
///
/// Deliberately NOT routed through [AuthErrorHandler]. A 401 means "we do not
/// know who you are" and correctly ends the session; a 402 means "we know
/// exactly who you are, and your company has not paid". Treating the second as
/// the first is what made this look like a login loop: the app cleared the
/// session, sent the user to the login screen, and the very next request was
/// refused again because signing in is also blocked on a locked workspace.
///
/// Two things are therefore preserved on purpose:
///
///  * THE SESSION. The token is still valid and will work the moment the
///    account is settled, so there is nothing to log out of.
///  * THE OFFLINE QUEUE. Punches recorded while the phone was offline are the
///    employee's own record of hours worked. Clearing them because their
///    employer missed an invoice would destroy attendance data - exactly what
///    the server side of this feature promises never to happen.
class WorkspaceSuspendedHandler {
  /// The stable code the API sends alongside the 402, so the app switches on a
  /// contract rather than on a human-readable sentence that may be translated.
  static const String code = 'workspace_suspended';

  static GlobalKey<NavigatorState>? navigatorKey;

  /// Guards against a burst of parallel requests each pushing the screen.
  static bool _showing = false;

  /// Is this response a suspended workspace, rather than any other 402?
  static bool matches(int? statusCode, dynamic body) {
    if (statusCode != 402) return false;

    // Fall back to the status code alone: a proxy or an older build may not
    // carry the body through, and a 402 from this API means only this.
    if (body is Map && body['code'] is String) {
      return body['code'] == code;
    }

    return true;
  }

  static String messageFrom(dynamic body) {
    if (body is Map && body['message'] is String) {
      final message = body['message'] as String;
      if (message.trim().isNotEmpty) return message;
    }

    return 'This workspace is suspended because the subscription is not active. '
        'No data has been deleted. Please contact your administrator.';
  }

  /// Show the suspended screen, replacing whatever is on top.
  static Future<void> handle({String? message}) async {
    if (_showing) return;

    final context = navigatorKey?.currentContext;
    if (context == null) {
      if (kDebugMode) {
        debugPrint('Workspace suspended, but no navigator context to show it');
      }
      return;
    }

    _showing = true;

    if (kDebugMode) {
      debugPrint('402 WORKSPACE SUSPENDED - session and offline queue kept');
    }

    if (context.mounted) {
      await Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(
          builder: (_) => WorkspaceSuspendedScreen(message: message),
        ),
        (route) => false,
      );
    }

    _showing = false;
  }

  /// Called when a request succeeds again, so a restored workspace can be
  /// shown the app rather than a stale suspension screen.
  static void reset() => _showing = false;
}
