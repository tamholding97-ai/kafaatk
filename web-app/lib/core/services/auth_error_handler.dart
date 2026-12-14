import 'package:flutter/material.dart';
import 'package:on_hrm/core/services/session_manager.dart';

/// Global service to handle authentication errors across the app
class AuthErrorHandler {
  static final AuthErrorHandler _instance = AuthErrorHandler._internal();
  factory AuthErrorHandler() => _instance;
  AuthErrorHandler._internal();

  // Global navigator key to access navigation context from anywhere
  static GlobalKey<NavigatorState>? navigatorKey;

  /// True while a teardown is already running.
  ///
  /// Session teardown makes network calls, and any of them can 401 - which used
  /// to land straight back in this method. There was no guard, so one 401 became
  /// an endless logout loop: 333 DELETE /device-token calls in a single day, and
  /// an employee who could not stay signed in long enough to use the app,
  /// because the cascade from the previous attempt wiped each new session
  /// seconds after login.
  ///
  /// Dropping re-entrant calls is correct rather than merely defensive: the
  /// session is already being cleared, so a second concurrent teardown has
  /// nothing left to do and can only interfere with the login that follows.
  static bool _handling = false;

  /// Handle 401 Unauthorized error
  /// This will:
  /// 1. Clear user session
  /// 2. Show a message to the user
  /// 3. Navigate to login screen
  static Future<void> handleUnauthorized({String? message}) async {
    if (_handling) {
      debugPrint('401 received while already ending the session - ignoring');
      return;
    }

    _handling = true;

    try {
      await _handleUnauthorized(message: message);
    } finally {
      _handling = false;
    }
  }

  static Future<void> _handleUnauthorized({String? message}) async {
    debugPrint('🚨 401 UNAUTHORIZED - Handling authentication error');

    // Clear user session
    await _clearSession();

    // Get the current context
    final context = navigatorKey?.currentContext;
    if (context == null) {
      debugPrint('❌ Navigator context is null, cannot navigate to login');
      return;
    }

    // Show error message to user
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            message ?? 'Your session has expired. Please login again.',
            style: const TextStyle(color: Colors.white),
          ),
          backgroundColor: Colors.red,
          duration: const Duration(seconds: 4),
          action: SnackBarAction(
            label: 'OK',
            textColor: Colors.white,
            onPressed: () {
              ScaffoldMessenger.of(context).hideCurrentSnackBar();
            },
          ),
        ),
      );
    }

    // Wait a bit for the snackbar to show
    await Future.delayed(const Duration(milliseconds: 500));

    // Navigate to login screen (Welcome screen)
    if (context.mounted) {
      // Remove all routes and navigate to welcome screen
      Navigator.of(context).pushNamedAndRemoveUntil('/', (route) => false);
    }
  }

  /// Clear user session data
  static Future<void> _clearSession() async {
    debugPrint('🗑️ Clearing user session...');

    try {
      // Routed through the single session boundary so the 401 path and the
      // manual logout path cannot drift apart. This used to clear four of the
      // eighteen persisted keys, leaving the previous user's timezone,
      // notification toggles and break timer in place.
      //
      // notifyServer: false - this teardown was caused by a 401, so the bearer
      // token is already dead and telling the server to forget this device
      // cannot succeed. Attempting it anyway is what created the logout loop.
      await SessionManager.endSession(notifyServer: false);

      debugPrint('✅ Session cleared successfully');
    } catch (e) {
      debugPrint('❌ Error clearing session: $e');
    }
  }

  /// Check if error is an authentication error
  static bool isAuthError(int? statusCode) {
    return statusCode == 401;
  }

  /// Get user-friendly error message for authentication errors
  static String getAuthErrorMessage(dynamic errorData) {
    if (errorData is Map<String, dynamic>) {
      if (errorData.containsKey('message')) {
        final message = errorData['message'] as String?;
        if (message != null) {
          // Check for common authentication error messages
          if (message.toLowerCase().contains('unauthenticated') ||
              message.toLowerCase().contains('unauthorized') ||
              message.toLowerCase().contains('token') ||
              message.toLowerCase().contains('expired')) {
            return 'Your session has expired. Please login again.';
          }
          return message;
        }
      }
    }
    return 'Your session has expired. Please login again.';
  }
}
