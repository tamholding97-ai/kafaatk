import 'package:flutter/foundation.dart';

/// Lightweight logger that silences output in release builds.
/// Use Logger.d/i/w/e instead of debugPrint in user-facing flows.
class Logger {
  Logger._();

  static void d(Object? message) {
    if (kDebugMode) {
      // ignore: avoid_print
      debugPrint(message?.toString());
    }
  }

  static void i(Object? message) {
    if (kDebugMode) {
      // ignore: avoid_print
      debugPrint(message?.toString());
    }
  }

  static void w(Object? message) {
    if (kDebugMode) {
      // ignore: avoid_print
      debugPrint(message?.toString());
    }
  }

  static void e(Object? message) {
    if (kDebugMode) {
      // ignore: avoid_print
      debugPrint(message?.toString());
    }
  }
}
