import 'package:flutter/services.dart';

/// Utility class for providing haptic feedback throughout the app
/// Enhances user experience with tactile responses to interactions
class HapticFeedbackHelper {
  /// Light haptic feedback for subtle interactions (e.g., button taps)
  static void lightImpact() {
    HapticFeedback.lightImpact();
  }

  /// Medium haptic feedback for standard interactions (e.g., selections)
  static void mediumImpact() {
    HapticFeedback.mediumImpact();
  }

  /// Heavy haptic feedback for important actions (e.g., confirmations, errors)
  static void heavyImpact() {
    HapticFeedback.heavyImpact();
  }

  /// Selection haptic feedback for list items, switches, etc.
  static void selectionClick() {
    HapticFeedback.selectionClick();
  }

  /// Vibrate feedback for notifications or alerts
  static void vibrate() {
    HapticFeedback.vibrate();
  }

  /// Error haptic feedback - uses heavy impact for error states
  static void error() {
    heavyImpact();
  }

  /// Success haptic feedback - uses medium impact for success states
  static void success() {
    mediumImpact();
  }

  /// Warning haptic feedback - uses light impact for warnings
  static void warning() {
    lightImpact();
  }
}
