import 'package:flutter/material.dart';
import 'package:flutter_quick_nav/flutter_quick_nav.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/app_button.dart';
import 'package:on_hrm/core/common_widgets/background_image.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/providers/settings/settings_provider.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/core/providers/language/locale_provider.dart';
import 'package:on_hrm/core/services/session_manager.dart';
import 'package:on_hrm/page/attendance_report/attendance_report.dart';
import 'package:on_hrm/page/tenant_gate/view/tenant_gate_screen.dart';
import 'package:on_hrm/page/content_pages/view/privacy_policy_screen.dart';
import 'package:on_hrm/page/content_pages/view/support_screen.dart';
import 'package:on_hrm/page/content_pages/view/terms_and_condition_screen.dart';
import 'package:on_hrm/page/settings_screen/widget/circle_avatar_widget.dart';
import 'package:on_hrm/page/settings_screen/widget/language_change_widget.dart';
import 'package:on_hrm/page/settings_screen/widget/password_change.dart';
import 'package:on_hrm/page/settings_screen/widget/settings_panel_items.dart';
import 'package:on_hrm/page/settings_screen/widget/settings_redirect_card_widget.dart';
import 'package:on_hrm/page/settings_screen/widget/theme_mode_widget.dart';
import 'package:on_hrm/page/settings_screen/widget/notification_settings_widget.dart';
import 'package:on_hrm/page/settings_screen/widget/delete_account_widget.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/common_widgets/animated_section.dart';

class SettingsPage extends StatefulWidget {
  const SettingsPage({super.key});

  @override
  State<SettingsPage> createState() => _SettingsPageState();
}

class _SettingsPageState extends State<SettingsPage> {
  bool _hasAnimated = false;

  @override
  void initState() {
    super.initState();
    // Reload avatar when settings page opens
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final homeProvider = Provider.of<HomeProvider>(context, listen: false);
      homeProvider.reloadUserAvatar();

      // Mark animations as complete after all animations have time to play
      // Last animation: 900ms delay + 600ms duration = 1500ms, add buffer
      Future.delayed(const Duration(milliseconds: 1600), () {
        if (mounted) {
          setState(() {
            _hasAnimated = true;
          });
        }
      });
    });
  }

  @override
  Widget build(BuildContext context) {
    return Consumer2<SettingsProvider, LocaleProvider>(
      builder: (context, settingsProvider, localeProvider, _) {
        return Stack(
          children: [
            BackgroundImage(),
            Scaffold(
              backgroundColor: Colors.transparent,
              resizeToAvoidBottomInset: true,
              body: SafeArea(
                child: SingleChildScrollView(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 20),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      spacing: 16,
                      children: [
                        // Animated Title
                        AnimatedHomeTopBar(
                          delay: _hasAnimated ? 0 : 0,
                          skipAnimation: _hasAnimated,
                          child: Padding(
                            padding: const EdgeInsets.symmetric(vertical: 16.0),
                            child: Text(
                              'settings'.tr(),
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                              ).copyWith(
                                color:
                                    Theme.of(
                                      context,
                                    ).textTheme.titleLarge?.color,
                              ),
                            ),
                          ),
                        ),
                        // Animated Avatar
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 100,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 30.0,
                          child: Center(
                            child: Padding(
                              padding: const EdgeInsets.all(8.0),
                              child: CircleAvatarWidget(),
                            ),
                          ),
                        ),

                        // Animated Settings Items
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 200,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsRedirectCardWidget(
                            title: 'attendance_report'.tr(),
                            imagePath: AppImages.attendanceReport,
                            onTap:
                                () => FlutterQuickNav.push(
                                  context,
                                  AttendanceReport(),
                                ),
                          ),
                        ),
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 300,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsPanelItems(
                            title: 'password_change'.tr(),
                            imagePath: AppImages.passwordChange,
                            expandItem: PasswordChange(),
                          ),
                        ),

                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 400,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsPanelItems(
                            title: 'changeLanguage'.tr(),
                            imagePath: AppImages.changeLanguage,
                            expandItem: LanguageChangeWidget(),
                          ),
                        ),
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 500,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsPanelItems(
                            title: 'theme_mode'.tr(),
                            imagePath: AppImages.themeMode,
                            expandItem: ThemeModeWidget(),
                          ),
                        ),
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 550,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsPanelItems(
                            title: 'Notification Settings',
                            imagePath:
                                'assets/icons/notification_settings.webp',
                            expandItem: NotificationSettingsWidget(),
                          ),
                        ),
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 600,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsRedirectCardWidget(
                            title: 'privacy_policy'.tr(),
                            imagePath: AppImages.privacyPolicy,
                            onTap:
                                () => FlutterQuickNav.push(
                                  context,
                                  PrivacyPolicyScreen(),
                                ),
                          ),
                        ),
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 700,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsRedirectCardWidget(
                            title: 'support_policy'.tr(),
                            imagePath: 'assets/app_icons/support_icon.webp',
                            onTap:
                                () => FlutterQuickNav.push(
                                  context,
                                  SupportScreen(),
                                ),
                          ),
                        ),
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 800,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 35.0,
                          child: SettingsRedirectCardWidget(
                            title: 'terms_conditions'.tr(),
                            imagePath: AppImages.termsCondition,
                            onTap:
                                () => FlutterQuickNav.push(
                                  context,
                                  TermsAndConditionScreen(),
                                ),
                          ),
                        ),

                        // Animated Delete Account (iOS only)
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 850,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 40.0,
                          child: const DeleteAccountWidget(),
                        ),

                        // Animated Logout Button
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 900,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 40.0,
                          child: AppButton(
                            title: 'logout'.tr(),
                            leadIcon:
                                settingsProvider.isLoading
                                    ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        color: AppColors.white,
                                        strokeWidth: 2,
                                      ),
                                    )
                                    : const Icon(
                                      Icons.logout,
                                      color: AppColors.white,
                                      size: AppSpacing.iconXll,
                                    ),
                            onTap:
                                settingsProvider.isLoading
                                    ? null
                                    : () => settingsProvider.logout(context),
                          ),
                        ),

                        // Switch company.
                        //
                        // Separate from logout on purpose: logout keeps the
                        // workspace bound so the next person at a shared device
                        // does not have to rescan, while this unbinds it
                        // entirely and sends the app back to the QR gate.
                        AnimatedSection(
                          delay: _hasAnimated ? 0 : 950,
                          skipAnimation: _hasAnimated,
                          duration: const Duration(milliseconds: 600),
                          curve: Curves.easeOutCubic,
                          slideOffset: 40.0,
                          child: Padding(
                            padding: const EdgeInsets.only(top: AppSpacing.md),
                            child: TextButton.icon(
                              onPressed:
                                  settingsProvider.isLoading
                                      ? null
                                      : () => _confirmSwitchWorkspace(context),
                              icon: const Icon(
                                Icons.swap_horiz,
                                size: AppSpacing.iconXl,
                                color: AppColors.textSecondary,
                              ),
                              label: Text(
                                'switch_company'.tr(),
                                style: const TextStyle(
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: 100),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  /// Confirm before unbinding the workspace.
  ///
  /// Worth a dialog rather than a single tap: the employee has to find and scan
  /// their company code again afterwards, and anything still queued offline for
  /// this workspace stops being reachable from the app.
  Future<void> _confirmSwitchWorkspace(BuildContext context) async {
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

    // Clears the session AND the workspace binding, and resets the HTTP client
    // so nothing is sent to the old host afterwards.
    await SessionManager.switchWorkspace();

    if (context.mounted) {
      FlutterQuickNav.pushAndRemoveUntil(context, const TenantGateScreen());
    }
  }
}
