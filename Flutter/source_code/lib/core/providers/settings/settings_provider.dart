import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_quick_nav/flutter_quick_nav.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/services/session_manager.dart';
import 'package:on_hrm/data/repositories/log_out_repository/log_out_repository.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/page/splash/view/splash.dart';

class SettingsProvider extends ChangeNotifier {
  bool _isLoading = false;
  bool get isLoading => _isLoading;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  // Show logout confirmation dialog
  Future<bool> showLogoutDialog(BuildContext context) async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    final shouldLogout = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      barrierColor:
          isDarkMode ? Colors.black.withValues(alpha: 0.8) : Colors.black87,
      builder:
          (context) => Dialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(20),
            ),
            backgroundColor: isDarkMode ? theme.cardColor : Colors.white,
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(20),
                color: isDarkMode ? theme.cardColor : Colors.white,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Icon Container
                  Container(
                    width: 80,
                    height: 80,
                    decoration: BoxDecoration(
                      color:
                          isDarkMode
                              ? Colors.red[900]!.withValues(alpha: 0.2)
                              : AppColors.errorColor.withValues(alpha: 0.1),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.logout_rounded,
                      size: 40,
                      color:
                          isDarkMode ? Colors.red[300] : AppColors.errorColor,
                    ),
                  ),
                  const SizedBox(height: 20),

                  // Title
                  Text(
                    'logout'.tr(),
                    style: AppTextStyles.heading2.copyWith(
                      fontSize: 22,
                      fontWeight: FontWeight.w700,
                      color: theme.textTheme.titleLarge?.color,
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Message
                  Text(
                    'logout_confirmation_message'.tr(),
                    textAlign: TextAlign.center,
                    style: AppTextStyles.body1.copyWith(
                      fontSize: 15,
                      color: theme.textTheme.bodyMedium?.color,
                      height: 1.5,
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Buttons
                  Row(
                    children: [
                      // Cancel Button
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () => Navigator.pop(context, false),
                          style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            side: BorderSide(
                              color:
                                  isDarkMode
                                      ? Colors.grey.shade700
                                      : AppColors.lightGrey,
                              width: 1.5,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: Text(
                            'cancel'.tr(),
                            style: AppTextStyles.body2.copyWith(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                              color: theme.textTheme.bodyLarge?.color,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),

                      // Logout Button
                      Expanded(
                        child: ElevatedButton(
                          onPressed: () => Navigator.pop(context, true),
                          style: ElevatedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 14),
                            backgroundColor: AppColors.errorColor,
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            elevation: 0,
                          ),
                          child: Text(
                            'logout'.tr(),
                            style: AppTextStyles.body2.copyWith(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
    );

    return shouldLogout ?? false;
  }

  // Handle logout functionality
  Future<void> logout(BuildContext context) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      // Show confirmation dialog first
      final shouldLogout = await showLogoutDialog(context);

      if (!shouldLogout) {
        _isLoading = false;
        notifyListeners();
        return;
      }

      // Call logout API
      if (kDebugMode) {
        debugPrint('=== CALLING LOGOUT API ===');
      }

      final apiResponse = await LogOutRepository.logOut();

      if (kDebugMode) {
        debugPrint('=== LOGOUT API RESPONSE ===');
        debugPrint('Success: ${apiResponse.result}');
        debugPrint('Message: ${apiResponse.message}');
        debugPrint('HTTP Code: ${apiResponse.httpCode}');
      }

      // Logout API call completed (success or failure)
      // We proceed with local logout regardless of API response
      // This ensures user can always logout even if API fails

      // Remove the auth token and user data
      // Single session boundary. This used to remove four of the eighteen
      // persisted keys, leaving the user's timezone, notification toggles and
      // an in-flight break timer behind for the next person on the device.
      await SessionManager.endSession();

      _isLoading = false;
      notifyListeners();

      // Show success message if API call was successful
      if (apiResponse.result == true && context.mounted) {
        final isDarkMode = Theme.of(context).brightness == Brightness.dark;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(apiResponse.message ?? 'logout_successful'.tr()),
            backgroundColor: isDarkMode ? Colors.green[700] : Colors.green,
            duration: const Duration(seconds: 2),
          ),
        );
      }

      // Navigate to splash screen and clear all previous routes
      if (context.mounted) {
        // Small delay to show success message
        await Future.delayed(const Duration(milliseconds: 500));
        if (context.mounted) {
          FlutterQuickNav.pushAndRemoveUntil(context, const SplashPage());
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('=== LOGOUT ERROR ===');
        debugPrint('Error: $e');
      }

      _isLoading = false;
      _errorMessage = 'Failed to logout: ${e.toString()}';
      notifyListeners();

      // Even if there's an error, proceed with local logout
      // This ensures user can always logout
      try {
        // Single session boundary. This used to remove four of the eighteen
        // persisted keys, leaving the user's timezone, notification toggles and
        // an in-flight break timer behind for the next person on the device.
        await SessionManager.endSession();
      } catch (clearError) {
        if (kDebugMode) {
          debugPrint('Error clearing local data: $clearError');
        }
      }

      // Show error message
      if (context.mounted) {
        final isDarkMode = Theme.of(context).brightness == Brightness.dark;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(_errorMessage!),
            backgroundColor: isDarkMode ? Colors.red[300] : Colors.red,
          ),
        );

        // Still navigate to splash screen even on error
        await Future.delayed(const Duration(milliseconds: 500));
        if (context.mounted) {
          FlutterQuickNav.pushAndRemoveUntil(context, const SplashPage());
        }
      }
    }
  }

  // Show delete account confirmation dialog
  Future<bool> showDeleteAccountDialog(BuildContext context) async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    final shouldDelete = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      barrierColor:
          isDarkMode ? Colors.black.withValues(alpha: 0.85) : Colors.black87,
      builder:
          (context) => Dialog(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(24),
            ),
            backgroundColor: isDarkMode ? theme.cardColor : Colors.white,
            elevation: 8,
            child: Container(
              padding: const EdgeInsets.all(28),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(24),
                color: isDarkMode ? theme.cardColor : Colors.white,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Warning Icon
                  Container(
                    width: 90,
                    height: 90,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [
                          Colors.red.shade400,
                          Colors.red.shade600,
                        ],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: Colors.red.withValues(alpha: 0.3),
                          blurRadius: 20,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: const Icon(
                      Icons.warning_rounded,
                      size: 48,
                      color: Colors.white,
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Title
                  Text(
                    'delete_account_title'.tr(),
                    textAlign: TextAlign.center,
                    style: AppTextStyles.heading2.copyWith(
                      fontSize: 24,
                      fontWeight: FontWeight.w700,
                      color: theme.textTheme.titleLarge?.color,
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Warning Message
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.red.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: Colors.red.withValues(alpha: 0.2),
                        width: 1,
                      ),
                    ),
                    child: Text(
                      'delete_account_warning'.tr(),
                      textAlign: TextAlign.center,
                      style: AppTextStyles.body1.copyWith(
                        fontSize: 15,
                        color: theme.textTheme.bodyMedium?.color,
                        height: 1.6,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
                  const SizedBox(height: 28),

                  // Buttons
                  Row(
                    children: [
                      // Cancel Button
                      Expanded(
                        child: OutlinedButton(
                          onPressed: () => Navigator.pop(context, false),
                          style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            side: BorderSide(
                              color:
                                  isDarkMode
                                      ? Colors.grey.shade700
                                      : AppColors.lightGrey,
                              width: 2,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                          ),
                          child: Text(
                            'cancel'.tr(),
                            style: AppTextStyles.body2.copyWith(
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                              color: theme.textTheme.bodyLarge?.color,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),

                      // Delete Button
                      Expanded(
                        child: ElevatedButton(
                          onPressed: () => Navigator.pop(context, true),
                          style: ElevatedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            backgroundColor: Colors.red.shade600,
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(14),
                            ),
                            elevation: 2,
                            shadowColor: Colors.red.withValues(alpha: 0.4),
                          ),
                          child: Text(
                            'delete_permanently'.tr(),
                            style: AppTextStyles.body2.copyWith(
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
    );

    return shouldDelete ?? false;
  }

  // Handle delete account functionality
  Future<void> deleteAccount(BuildContext context) async {
    try {
      _isLoading = true;
      _errorMessage = null;
      notifyListeners();

      // Call delete account API
      if (kDebugMode) {
        debugPrint('=== CALLING DELETE ACCOUNT API ===');
      }

      // TODO: Replace with actual delete account API endpoint
      // final apiResponse = await DeleteAccountRepository.deleteAccount();

      // For now, simulate API call
      await Future.delayed(const Duration(seconds: 2));

      if (kDebugMode) {
        debugPrint('=== DELETE ACCOUNT API CALLED ===');
        // debugPrint('Success: ${apiResponse.result}');
        // debugPrint('Message: ${apiResponse.message}');
        // debugPrint('HTTP Code: ${apiResponse.httpCode}');
      }

      // After successful deletion, clear all user data
      // Single session boundary. This used to remove four of the eighteen
      // persisted keys, leaving the user's timezone, notification toggles and
      // an in-flight break timer behind for the next person on the device.
      await SessionManager.endSession();

      _isLoading = false;
      notifyListeners();

      // Show success message
      if (context.mounted) {
        final isDarkMode = Theme.of(context).brightness == Brightness.dark;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('delete_account_success'.tr()),
            backgroundColor: isDarkMode ? Colors.green[700] : Colors.green,
            duration: const Duration(seconds: 2),
          ),
        );
      }

      // Navigate to splash screen and clear all previous routes
      if (context.mounted) {
        await Future.delayed(const Duration(milliseconds: 500));
        if (context.mounted) {
          FlutterQuickNav.pushAndRemoveUntil(context, const SplashPage());
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('=== DELETE ACCOUNT ERROR ===');
        debugPrint('Error: $e');
      }

      _isLoading = false;
      _errorMessage = 'Failed to delete account: ${e.toString()}';
      notifyListeners();

      // Show error message
      if (context.mounted) {
        final isDarkMode = Theme.of(context).brightness == Brightness.dark;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(_errorMessage!),
            backgroundColor: isDarkMode ? Colors.red[300] : Colors.red,
            duration: const Duration(seconds: 3),
          ),
        );
      }
    }
  }

  // Clear error message
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
