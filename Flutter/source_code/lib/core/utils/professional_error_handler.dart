import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

/// Utilities for mapping technical errors to user-friendly UI signals.
///
/// Converts backend/transport error messages into friendly text, iconography,
/// and colors suitable for display. The mapping is heuristic/string-based to
/// avoid coupling to specific backend error types.
class ErrorMessageHandler {
  /// Returns a friendly message based on the incoming error string.
  static String getUserFriendlyMessage(String? technicalError) {
    if (technicalError == null || technicalError.trim().isEmpty) {
      return 'Something went wrong. Please try again.';
    }

    final error = technicalError.toLowerCase().trim();

    if (_containsDatabaseError(error)) {
      return 'Service temporarily unavailable. Our team has been notified.';
    }

    if (_containsNetworkError(error)) {
      return 'Please check your internet connection and try again.';
    }

    if (error.contains('500') || error.contains('internal server error')) {
      return 'Server error. Please try again in a few moments.';
    }

    if (error.contains('unauthorized') ||
        error.contains('401') ||
        error.contains('token')) {
      return 'Your session has expired. Please login again.';
    }

    if (error.contains('not found') || error.contains('404')) {
      return 'The requested information could not be found.';
    }

    if (error.contains('validation') || error.contains('invalid')) {
      return 'Please check your input and try again.';
    }

    return 'Unable to load data. Please try again.';
  }

  /// Suggests an appropriate icon for the given error.
  static IconData getErrorIcon(String? technicalError) {
    if (technicalError == null || technicalError.trim().isEmpty) {
      return Icons.error_outline_rounded;
    }

    final error = technicalError.toLowerCase().trim();

    if (_containsNetworkError(error)) {
      return Icons.wifi_off_rounded;
    }

    if (_containsDatabaseError(error)) {
      return Icons.storage_rounded;
    }

    if (error.contains('unauthorized') || error.contains('401')) {
      return Icons.lock_outline_rounded;
    }

    if (error.contains('not found') || error.contains('404')) {
      return Icons.search_off_rounded;
    }

    return Icons.error_outline_rounded;
  }

  /// Suggests a color that matches the severity/type of error.
  static Color getErrorColor(String? technicalError) {
    if (technicalError == null || technicalError.trim().isEmpty) {
      return AppColors.errorColor;
    }

    final error = technicalError.toLowerCase().trim();

    if (_containsNetworkError(error)) {
      return AppColors.secondary;
    }

    if (_containsDatabaseError(error)) {
      return AppColors.blue;
    }

    if (error.contains('unauthorized') || error.contains('401')) {
      return AppColors.errorColor;
    }

    return AppColors.errorColor;
  }

  static bool _containsNetworkError(String error) {
    return error.contains('connection') ||
        error.contains('network') ||
        error.contains('timeout');
  }

  static bool _containsDatabaseError(String error) {
    return error.contains('sqlstate') ||
        error.contains('table') ||
        error.contains('database') ||
        error.contains('notifications') ||
        error.contains('base table');
  }
}

/// A polished, user-friendly error screen widget with optional retry action.
class ProfessionalErrorScreen extends StatelessWidget {
  final String? title;
  final String? message;
  final String? technicalError;
  final String? buttonText;
  final VoidCallback? onRetry;
  final IconData? icon;
  final Color? iconColor;
  final bool showTechnicalDetails;

  const ProfessionalErrorScreen({
    super.key,
    this.title,
    this.message,
    this.technicalError,
    this.buttonText,
    this.onRetry,
    this.icon,
    this.iconColor,
    this.showTechnicalDetails = false,
  });

  @override
  Widget build(BuildContext context) {
    final msg =
        message ?? ErrorMessageHandler.getUserFriendlyMessage(technicalError);
    final errIcon = icon ?? ErrorMessageHandler.getErrorIcon(technicalError);
    final errColor =
        iconColor ?? ErrorMessageHandler.getErrorColor(technicalError);

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24.0),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          TweenAnimationBuilder<double>(
            duration: const Duration(milliseconds: 600),
            tween: Tween(begin: 0.0, end: 1.0),
            builder: (context, value, child) {
              return Transform.scale(
                scale: value,
                child: Container(
                  width: 100,
                  height: 100,
                  decoration: BoxDecoration(
                    color: errColor.withValues(alpha: 0.1),
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: errColor.withValues(alpha: 0.2),
                      width: 2,
                    ),
                  ),
                  child: Icon(errIcon, size: 50, color: errColor),
                ),
              );
            },
          ),

          const SizedBox(height: 32),

          Text(
            title ?? 'Unable to Load Data',
            style: AppTextStyles.heading2.copyWith(
              color: AppColors.black,
              fontWeight: FontWeight.w700,
              fontSize: 24,
            ),
            textAlign: TextAlign.center,
          ),

          const SizedBox(height: 16),

          Text(
            msg,
            style: AppTextStyles.body1.copyWith(
              color: AppColors.textSecondary,
              height: 1.6,
              fontSize: 16,
            ),
            textAlign: TextAlign.center,
          ),

          if (showTechnicalDetails && technicalError != null) ...[
            const SizedBox(height: 24),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: AppColors.lightGrey.withValues(alpha: 0.3),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.lightGrey, width: 1),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Technical Details:',
                    style: AppTextStyles.body2.copyWith(
                      fontWeight: FontWeight.w600,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    technicalError!,
                    style: AppTextStyles.caption.copyWith(
                      color: AppColors.textSecondary,
                      fontFamily: 'monospace',
                    ),
                  ),
                ],
              ),
            ),
          ],

          const SizedBox(height: 40),

          if (onRetry != null)
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: onRetry,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.blue,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 16),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  elevation: 0,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.refresh_rounded, size: 20),
                    const SizedBox(width: 8),
                    Text(
                      buttonText ?? 'Try Again',
                      style: AppTextStyles.body1.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                        fontSize: 16,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
