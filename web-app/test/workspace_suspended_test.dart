import 'package:flutter_test/flutter_test.dart';
import 'package:on_hrm/core/services/auth_error_handler.dart';
import 'package:on_hrm/core/services/workspace_suspended_handler.dart';

/// A suspended workspace must be recognised as its own thing, not as an auth
/// failure.
///
/// The distinction is the whole point. A 401 ends the session and sends the
/// user to the login screen; on a suspended workspace the login screen is
/// itself refused, so doing that produces a loop the employee cannot escape -
/// and clearing the session takes their offline punches with it.
void main() {
  group('recognising a suspended workspace', () {
    test('a 402 carrying the contract code is recognised', () {
      expect(
        WorkspaceSuspendedHandler.matches(402, {
          'success': false,
          'code': 'workspace_suspended',
          'message': 'This workspace is suspended...',
        }),
        isTrue,
      );
    });

    test('a bare 402 is still recognised', () {
      // A proxy, an older build, or an empty body must not make the app fall
      // through to the auth path.
      expect(WorkspaceSuspendedHandler.matches(402, null), isTrue);
      expect(WorkspaceSuspendedHandler.matches(402, 'not json'), isTrue);
    });

    test('a 402 carrying a DIFFERENT code is not treated as suspension', () {
      expect(
        WorkspaceSuspendedHandler.matches(402, {'code': 'quota_exceeded'}),
        isFalse,
      );
    });

    test('a 401 is never treated as suspension', () {
      expect(WorkspaceSuspendedHandler.matches(401, null), isFalse);
      expect(
        WorkspaceSuspendedHandler.matches(401, {'code': 'workspace_suspended'}),
        isFalse,
      );
    });

    test('ordinary statuses are ignored', () {
      for (final status in [200, 403, 404, 422, 500, null]) {
        expect(
          WorkspaceSuspendedHandler.matches(status, null),
          isFalse,
          reason: 'status $status should not be a suspension',
        );
      }
    });
  });

  group('the two handlers stay separate', () {
    test('AuthErrorHandler does not claim a 402', () {
      // If this ever returns true the interceptor order stops mattering and a
      // suspended workspace silently starts ending sessions again.
      expect(AuthErrorHandler.isAuthError(402), isFalse);
      expect(AuthErrorHandler.isAuthError(401), isTrue);
    });
  });

  group('the message shown to the employee', () {
    test('uses the server sentence when there is one', () {
      final message = WorkspaceSuspendedHandler.messageFrom({
        'message': 'Acme is suspended. Contact your administrator.',
      });

      expect(message, contains('Acme is suspended'));
    });

    test('falls back to something useful when there is not', () {
      for (final body in [
        null,
        <String, dynamic>{},
        {'message': '   '},
      ]) {
        final message = WorkspaceSuspendedHandler.messageFrom(body);

        expect(message, isNotEmpty);
        // The fear on seeing this screen is that records have been lost, so
        // the fallback must address it.
        expect(message.toLowerCase(), contains('no data has been deleted'));
      }
    });
  });
}
