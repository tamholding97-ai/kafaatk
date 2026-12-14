import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/app_button.dart';
import 'package:on_hrm/core/common_widgets/auth_text_field.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/providers/auth/auth_provider.dart';
import 'package:on_hrm/core/services/session_manager.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/responsive/adaptive_scaffold.dart';
import 'package:on_hrm/core/responsive/breakpoints.dart';
import 'package:go_router/go_router.dart';
import 'package:on_hrm/core/router/routes.dart';

class LoginScreen extends StatelessWidget {
  const LoginScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final authProvider = context.watch<AuthProvider>();

    return Stack(
      children: [
        const BackgroundImage(),
        AdaptiveScaffold(
      contentWidth: ContentWidth.form,
          backgroundColor: Colors.transparent,
          resizeToAvoidBottomInset: true,
          body: SingleChildScrollView(
            child: ConstrainedBox(
              constraints: BoxConstraints(
                minHeight: MediaQuery.of(context).size.height,
              ),
              child: IntrinsicHeight(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    AppCard(
                      margin: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.lg,
                        vertical: AppSpacing.lg,
                      ),
                      padding: EdgeInsets.symmetric(
                        horizontal: AppSpacing.lg,
                        vertical: AppSpacing.lg,
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('loginNow'.tr(), style: AppTextStyles.heading1),
                          const SizedBox(height: AppSpacing.md),

                          // Email Field - NOW CONNECTED
                          AuthFormField(
                            controller: authProvider.emailController,
                            hintText: 'enterEmailAddress'.tr(),
                            title: 'email'.tr(),
                          ),
                          const SizedBox(height: AppSpacing.md),

                          // Password Field - NOW CONNECTED
                          AuthFormField(
                            controller: authProvider.passwordController,
                            hintText: 'enterPassword'.tr(),
                            title: 'password'.tr(),
                            isPassword: true,
                          ),
                          const SizedBox(height: AppSpacing.md),

                          // Error Message Display
                          if (authProvider.errorMessage != null) ...[
                            Builder(
                              builder: (context) {
                                final theme = Theme.of(context);
                                final isDarkMode =
                                    theme.brightness == Brightness.dark;
                                final errorColor =
                                    isDarkMode
                                        ? Colors.red[300]!
                                        : Colors.red.shade700;
                                return Container(
                                  padding: const EdgeInsets.all(AppSpacing.sm),
                                  decoration: BoxDecoration(
                                    color:
                                        isDarkMode
                                            ? Colors.red[900]!.withValues(
                                              alpha: 0.2,
                                            )
                                            : Colors.red.shade50,
                                    borderRadius: BorderRadius.circular(
                                      AppSpacing.radiusSm,
                                    ),
                                    border: Border.all(
                                      color:
                                          isDarkMode
                                              ? Colors.red[300]!.withValues(
                                                alpha: 0.5,
                                              )
                                              : Colors.red.shade200,
                                    ),
                                  ),
                                  child: Row(
                                    children: [
                                      Icon(
                                        Icons.error_outline,
                                        color: errorColor,
                                        size: 20,
                                      ),
                                      const SizedBox(width: AppSpacing.sm),
                                      Expanded(
                                        child: Text(
                                          authProvider.errorMessage!,
                                          style: TextStyle(
                                            color: errorColor,
                                            fontSize: 14,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                );
                              },
                            ),
                            const SizedBox(height: AppSpacing.md),
                          ],

                          // Align(
                          //   alignment: Alignment.bottomLeft,
                          //   child: Semantics(
                          //     button: true,
                          //     hint: 'forgotPasswordLink'.tr(),
                          //     child: GestureDetector(
                          //       onTap: () {
                          //         FlutterQuickNav.push(
                          //           context,
                          //           const ResetPasswordScreen(),
                          //         );
                          //       },
                          //       child: Text(
                          //         'forgetPassword'.tr(),
                          //         style: AppTextStyles.buttonText.copyWith(
                          //           color: AppColors.blue,
                          //         ),
                          //       ),
                          //     ),
                          //   ),
                          // ),
                          const SizedBox(height: AppSpacing.md),

                          // Login Button with Loading State
                          AppButton(
                            title:
                                authProvider.isLoading
                                    ? 'Loading..'.tr()
                                    : 'login'.tr(),
                            leadIcon:
                                authProvider.isLoading
                                    ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        color: AppColors.white,
                                        strokeWidth: 2,
                                      ),
                                    )
                                    : const Icon(
                                      Icons.login,
                                      color: AppColors.white,
                                      size: AppSpacing.iconXll,
                                    ),
                            onTap:
                                authProvider.isLoading
                                    ? null
                                    : () {
                                      // Validate inputs
                                      if (authProvider.emailController.text
                                          .trim()
                                          .isEmpty) {
                                        _showError(
                                          context,
                                          'Please Enter Email'.tr(),
                                        );
                                        return;
                                      }
                                      if (authProvider.passwordController.text
                                          .trim()
                                          .isEmpty) {
                                        _showError(
                                          context,
                                          'Please Enter Password'.tr(),
                                        );
                                        return;
                                      }

                                      // Clear previous errors
                                      authProvider.clearError();

                                      // Perform login
                                      context.read<AuthProvider>().login(
                                        context,
                                      );
                                    },
                          ),

                          /*
                           * Which workspace this is, and a way out of it.
                           *
                           * Without this, someone who scanned the wrong company
                           * code was stuck: the only other "switch company"
                           * action lives in Settings, which is behind a login
                           * they cannot complete against the wrong workspace.
                           * Naming the workspace also lets them notice the
                           * mistake before typing a password into it.
                           */
                          if (TenantStore.hasTenant) ...[
                            const SizedBox(height: AppSpacing.md),
                            Center(
                              child: Column(
                                children: [
                                  Text(
                                    '${'gate_signing_in_to'.tr()} ${TenantStore.subdomain}',
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(
                                      fontSize: 13,
                                      color: AppColors.textSecondary,
                                    ),
                                  ),
                                  TextButton(
                                    onPressed:
                                        authProvider.isLoading
                                            ? null
                                            : () => _switchCompany(context),
                                    child: Text(
                                      'switch_company'.tr(),
                                      style: const TextStyle(
                                        fontSize: 13.5,
                                        color: AppColors.brandPrimary,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  /// Unbind this workspace and go back to the QR gate.
  ///
  /// Confirmed first: it is a one-tap action sitting under a login form, and an
  /// accidental tap would send the employee off to find their company code
  /// again. Routed through SessionManager so the binding, the session and the
  /// HTTP client are cleared together rather than drifting apart.
  Future<void> _switchCompany(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder:
          (dialogContext) => AlertDialog(
            title: Text('switch_company'.tr()),
            content: Text('switch_company_warning'.tr()),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(false),
                child: Text('cancel'.tr()),
              ),
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(true),
                child: Text('switch_company_confirm'.tr()),
              ),
            ],
          ),
    );

    if (confirmed != true) return;

    await SessionManager.switchWorkspace();

    if (context.mounted) {
      context.go(AppRoute.gate);
    }
  }

  void _showError(BuildContext context, String message) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isDarkMode ? Colors.red[300] : Colors.red,
        duration: const Duration(seconds: 3),
      ),
    );
  }
}
