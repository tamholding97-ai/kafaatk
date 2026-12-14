import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/utils/haptic_feedback_helper.dart';

/// Enhanced app button with haptic feedback and improved accessibility
class AppButton extends StatelessWidget {
  const AppButton({
    super.key,
    this.title,
    this.onTap,
    this.isLoading = false,
    this.isEnabled = true,
    this.backgroundColor,
    this.textColor,
    this.borderRadius,
    this.padding,
    this.leadIcon,
    this.icon,
    this.trailIcon,
    this.spacing,
    this.enableHapticFeedback = true,
    this.hapticType,
  });

  final Widget? leadIcon;
  final Widget? icon;
  final Widget? trailIcon;
  final String? title;
  final Function()? onTap;
  final bool isLoading;
  final bool isEnabled;
  final Color? backgroundColor;
  final Color? textColor;
  final double? borderRadius;
  final EdgeInsetsGeometry? padding;
  final double? spacing;
  final bool enableHapticFeedback;
  final HapticType? hapticType;

  void _handleTap() {
    if (enableHapticFeedback) {
      switch (hapticType) {
        case HapticType.light:
          HapticFeedbackHelper.lightImpact();
          break;
        case HapticType.medium:
          HapticFeedbackHelper.mediumImpact();
          break;
        case HapticType.heavy:
          HapticFeedbackHelper.heavyImpact();
          break;
        case HapticType.selection:
          HapticFeedbackHelper.selectionClick();
          break;
        default:
          HapticFeedbackHelper.mediumImpact();
      }
    }
    onTap?.call();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final bool canTap = isEnabled && !isLoading && onTap != null;

    return Semantics(
      button: true,
      enabled: canTap,
      label: title ?? 'Button',
      hint: canTap ? 'Double tap to activate' : 'Button disabled',
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: canTap ? _handleTap : null,
          borderRadius: BorderRadius.circular(
            borderRadius ?? AppSpacing.radiusMd,
          ),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            padding:
                padding ??
                const EdgeInsets.symmetric(
                  vertical: AppSpacing.md,
                  horizontal: AppSpacing.xl,
                ),
            width: double.infinity,
            decoration: BoxDecoration(
              color:
                  canTap
                      ? (backgroundColor ?? AppColors.blue)
                      : AppColors.lightBlack.withValues(alpha: 0.3),
              borderRadius: BorderRadius.circular(
                borderRadius ?? AppSpacing.radiusMd,
              ),
              boxShadow:
                  canTap
                      ? [
                        BoxShadow(
                          color:
                              isDarkMode
                                  ? Colors.black.withValues(alpha: 0.5)
                                  : AppColors.black.withValues(alpha: 0.1),
                          blurRadius: 4,
                          offset: const Offset(0, 2),
                        ),
                      ]
                      : null,
            ),
            child: Center(
              child:
                  isLoading
                      ? SizedBox(
                        height: 20,
                        width: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor: AlwaysStoppedAnimation<Color>(
                            textColor ?? AppColors.white,
                          ),
                        ),
                      )
                      : Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (leadIcon != null) ...[
                            leadIcon!,
                            const SizedBox(width: AppSpacing.sm),
                          ],
                          SizedBox(width: spacing ?? 0),
                          Text(
                            title ?? "",
                            style: AppTextStyles.buttonText.copyWith(
                              fontWeight: FontWeight.w600,
                              color: textColor ?? AppColors.white,
                            ),
                          ),
                          SizedBox(width: spacing ?? 0),
                          if (trailIcon != null) ...[
                            const SizedBox(width: AppSpacing.sm),
                            trailIcon!,
                          ],
                        ],
                      ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Haptic feedback types for different button interactions
enum HapticType { light, medium, heavy, selection }
