import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class FakeGpsDialog extends StatefulWidget {
  final String? reason;

  const FakeGpsDialog({super.key, this.reason});

  static Future<void> show(BuildContext context, {String? reason}) async {
    if (!context.mounted) return;

    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return showDialog<void>(
      context: context,
      barrierDismissible: false,
      barrierColor:
          isDarkMode
              ? Colors.black.withValues(alpha: 0.8)
              : Colors.black.withValues(alpha: 0.6),
      useSafeArea: true,
      useRootNavigator: true,
      builder: (BuildContext context) {
        return FakeGpsDialog(reason: reason);
      },
    );
  }

  @override
  State<FakeGpsDialog> createState() => _FakeGpsDialogState();
}

class _FakeGpsDialogState extends State<FakeGpsDialog>
    with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  late Animation<double> _scaleAnimation;
  late Animation<double> _fadeAnimation;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 400),
    );

    _scaleAnimation = Tween<double>(begin: 0.8, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeOutBack),
    );

    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeIn),
    );

    _animationController.forward();
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AnimatedBuilder(
      animation: _animationController,
      builder: (context, child) {
        return Transform.scale(
          scale: _scaleAnimation.value,
          child: Opacity(
            opacity: _fadeAnimation.value,
            child: Dialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(24),
              ),
              elevation: 0,
              backgroundColor: Colors.transparent,
              insetPadding: const EdgeInsets.symmetric(
                horizontal: 20,
                vertical: 24,
              ),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.of(context).size.height * 0.85,
                  maxWidth: double.infinity,
                ),
                child: SingleChildScrollView(
                  child: Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(24),
                      color: isDarkMode ? theme.cardColor : AppColors.white,
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(
                            alpha: isDarkMode ? 0.5 : 0.15,
                          ),
                          blurRadius: 20,
                          offset: const Offset(0, 10),
                        ),
                      ],
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          padding: const EdgeInsets.only(top: 32, bottom: 16),
                          child: Stack(
                            alignment: Alignment.center,
                            children: [
                              TweenAnimationBuilder<double>(
                                duration: const Duration(milliseconds: 600),
                                tween: Tween(begin: 0.0, end: 1.0),
                                builder: (context, value, child) {
                                  final theme = Theme.of(context);
                                  final isDarkMode =
                                      theme.brightness == Brightness.dark;
                                  return Container(
                                    width: 100 + (value * 20),
                                    height: 100 + (value * 20),
                                    decoration: BoxDecoration(
                                      color:
                                          isDarkMode
                                              ? Colors.red[900]!.withValues(
                                                alpha: 0.2 * value,
                                              )
                                              : AppColors.errorColor.withValues(
                                                alpha: 0.1 * value,
                                              ),
                                      shape: BoxShape.circle,
                                    ),
                                  );
                                },
                              ),
                              Container(
                                width: 100,
                                height: 100,
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                    colors: [
                                      AppColors.errorColor,
                                      AppColors.errorColor.withValues(
                                        alpha: 0.8,
                                      ),
                                    ],
                                    begin: Alignment.topLeft,
                                    end: Alignment.bottomRight,
                                  ),
                                  shape: BoxShape.circle,
                                  boxShadow: [
                                    BoxShadow(
                                      color: AppColors.errorColor.withValues(
                                        alpha: 0.3,
                                      ),
                                      blurRadius: 20,
                                      spreadRadius: 5,
                                    ),
                                  ],
                                ),
                                child: const Icon(
                                  Icons.location_off_rounded,
                                  size: 50,
                                  color: AppColors.white,
                                ),
                              ),
                            ],
                          ),
                        ),

                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 24),
                          child: Column(
                            children: [
                              Text(
                                'fake_gps_detected_title'.tr(),
                                style: AppTextStyles.heading2.copyWith(
                                  fontSize: 24,
                                  fontWeight: FontWeight.w700,
                                  color:
                                      isDarkMode
                                          ? Colors.red[300]
                                          : AppColors.errorColor,
                                  letterSpacing: -0.5,
                                ),
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                widget.reason ??
                                    'fake_gps_detected_message'.tr(),
                                style: AppTextStyles.body1.copyWith(
                                  fontSize: 15,
                                  color: theme.textTheme.bodyMedium?.color,
                                  height: 1.6,
                                ),
                                textAlign: TextAlign.center,
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 24),

                        Container(
                          margin: const EdgeInsets.symmetric(horizontal: 24),
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            gradient:
                                isDarkMode
                                    ? null
                                    : LinearGradient(
                                      colors: [
                                        const Color(0xFFFFF4E6),
                                        const Color(0xFFFFF9F0),
                                      ],
                                      begin: Alignment.topLeft,
                                      end: Alignment.bottomRight,
                                    ),
                            color:
                                isDarkMode
                                    ? AppColors.secondary.withValues(alpha: 0.1)
                                    : null,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(
                              color: AppColors.secondary.withValues(alpha: 0.3),
                              width: 1.5,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.secondary.withValues(
                                  alpha: isDarkMode ? 0.2 : 0.1,
                                ),
                                blurRadius: 8,
                                offset: const Offset(0, 4),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(8),
                                    decoration: BoxDecoration(
                                      color: AppColors.secondary.withValues(
                                        alpha: 0.2,
                                      ),
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: const Icon(
                                      Icons.info_rounded,
                                      size: 20,
                                      color: AppColors.secondary,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Text(
                                      'fake_gps_instructions_title'.tr(),
                                      style: AppTextStyles.heading3.copyWith(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.secondary,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 16),
                              _buildInstructionItem(
                                'fake_gps_instruction_1'.tr(),
                                Icons.app_blocking_rounded,
                              ),
                              const SizedBox(height: 12),
                              _buildInstructionItem(
                                'fake_gps_instruction_2'.tr(),
                                Icons.settings_rounded,
                              ),
                              const SizedBox(height: 12),
                              _buildInstructionItem(
                                'fake_gps_instruction_3'.tr(),
                                Icons.location_on_rounded,
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 32),

                        Padding(
                          padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
                          child: SizedBox(
                            width: double.infinity,
                            child: ElevatedButton(
                              onPressed: () {
                                _animationController.reverse().then((_) {
                                  if (mounted) {
                                    Navigator.of(context).pop();
                                  }
                                });
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.errorColor,
                                foregroundColor: AppColors.white,
                                padding: const EdgeInsets.symmetric(
                                  vertical: 18,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(14),
                                ),
                                elevation: 4,
                                shadowColor: AppColors.errorColor.withValues(
                                  alpha: 0.4,
                                ),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  const Icon(
                                    Icons.check_circle_outline_rounded,
                                    size: 22,
                                  ),
                                  const SizedBox(width: 8),
                                  Text(
                                    'got_it'.tr(),
                                    style: AppTextStyles.buttonText.copyWith(
                                      fontSize: 17,
                                      fontWeight: FontWeight.w600,
                                      letterSpacing: 0.5,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildInstructionItem(String text, IconData icon) {
    return Builder(
      builder: (context) {
        final theme = Theme.of(context);
        final isDarkMode = theme.brightness == Brightness.dark;

        return Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              margin: const EdgeInsets.only(top: 2),
              padding: const EdgeInsets.all(6),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? theme.cardColor
                        : AppColors.white.withValues(alpha: 0.8),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Icon(icon, size: 16, color: AppColors.secondary),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                text,
                style: AppTextStyles.body2.copyWith(
                  fontSize: 14,
                  color: theme.textTheme.bodyLarge?.color,
                  height: 1.5,
                ),
              ),
            ),
          ],
        );
      },
    );
  }
}
