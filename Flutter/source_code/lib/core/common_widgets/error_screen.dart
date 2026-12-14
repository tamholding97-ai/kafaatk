import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/utils/professional_error_handler.dart';
import 'package:on_hrm/core/utils/haptic_feedback_helper.dart';
import 'package:easy_localization/easy_localization.dart';

/// Enhanced error screen widget with improved UX, accessibility, and haptic feedback
class ErrorScreen extends StatefulWidget {
  final String? title;
  final String? message;
  final String? technicalError;
  final String? buttonText;
  final VoidCallback? onRetry;
  final IconData? icon;
  final Color? iconColor;
  final bool showTechnicalDetails;
  final bool enableHapticFeedback;

  const ErrorScreen({
    super.key,
    this.title,
    this.message,
    this.technicalError,
    this.buttonText,
    this.onRetry,
    this.icon,
    this.iconColor,
    this.showTechnicalDetails = false,
    this.enableHapticFeedback = true,
  });

  @override
  State<ErrorScreen> createState() => _ErrorScreenState();
}

class _ErrorScreenState extends State<ErrorScreen>
    with SingleTickerProviderStateMixin {
  late AnimationController _pulseController;
  bool _isRetrying = false;

  @override
  void initState() {
    super.initState();
    _pulseController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1500),
    )..repeat(reverse: true);

    // Trigger haptic feedback on error display
    if (widget.enableHapticFeedback) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        HapticFeedbackHelper.error();
      });
    }
  }

  @override
  void dispose() {
    _pulseController.dispose();
    super.dispose();
  }

  Future<void> _handleRetry() async {
    if (_isRetrying || widget.onRetry == null) return;

    setState(() => _isRetrying = true);
    HapticFeedbackHelper.mediumImpact();

    try {
      await Future.delayed(const Duration(milliseconds: 100));
      widget.onRetry?.call();
      // Reset retry state after a delay to allow the action to complete
      await Future.delayed(const Duration(milliseconds: 500));
    } finally {
      if (mounted) {
        setState(() => _isRetrying = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final msg =
        widget.message ??
        ErrorMessageHandler.getUserFriendlyMessage(widget.technicalError);
    final errIcon =
        widget.icon ?? ErrorMessageHandler.getErrorIcon(widget.technicalError);
    final errColor =
        widget.iconColor ??
        ErrorMessageHandler.getErrorColor(widget.technicalError);

    return Semantics(
      label: 'Error: ${widget.title ?? 'Unable to Load Data'}. $msg',
      hint:
          widget.onRetry != null
              ? 'Double tap to retry'
              : 'Error occurred, no retry available',
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.all(24.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            // Enhanced animated error icon with pulse effect
            TweenAnimationBuilder<double>(
              duration: const Duration(milliseconds: 600),
              tween: Tween(begin: 0.0, end: 1.0),
              curve: Curves.easeOutBack,
              builder: (context, value, child) {
                return Transform.scale(
                  scale: value,
                  child: AnimatedBuilder(
                    animation: _pulseController,
                    builder: (context, child) {
                      return Transform.scale(
                        scale: 1.0 + (_pulseController.value * 0.05),
                        child: Container(
                          width: 100,
                          height: 100,
                          decoration: BoxDecoration(
                            color: errColor.withValues(alpha: 0.1),
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: errColor.withValues(
                                alpha: 0.2 + (_pulseController.value * 0.1),
                              ),
                              width: 2,
                            ),
                            boxShadow: [
                              BoxShadow(
                                color: errColor.withValues(
                                  alpha: 0.1 * (1 - _pulseController.value),
                                ),
                                blurRadius: 20,
                                spreadRadius: 5,
                              ),
                            ],
                          ),
                          child: Icon(errIcon, size: 50, color: errColor),
                        ),
                      );
                    },
                  ),
                );
              },
            ),

            const SizedBox(height: 32),

            // Error title with accessibility
            Semantics(
              header: true,
              child: Text(
                widget.title ?? 'Unable to Load Data'.tr(),
                style: AppTextStyles.heading2.copyWith(
                  color: theme.textTheme.titleLarge?.color,
                  fontWeight: FontWeight.w700,
                  fontSize: 24,
                ),
                textAlign: TextAlign.center,
              ),
            ),

            const SizedBox(height: 16),

            // Error message
            Text(
              msg,
              style: AppTextStyles.body1.copyWith(
                color: theme.textTheme.bodySmall?.color,
                height: 1.6,
                fontSize: 16,
              ),
              textAlign: TextAlign.center,
            ),

            // Technical details (expandable)
            if (widget.showTechnicalDetails &&
                widget.technicalError != null) ...[
              const SizedBox(height: 24),
              Semantics(
                label: 'Technical error details',
                child: Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: theme.cardColor.withValues(alpha: 0.5),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: theme.dividerColor, width: 1),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Technical Details:'.tr(),
                        style: AppTextStyles.body2.copyWith(
                          fontWeight: FontWeight.w600,
                          color: theme.textTheme.titleMedium?.color,
                        ),
                      ),
                      const SizedBox(height: 8),
                      SelectableText(
                        widget.technicalError!,
                        style: AppTextStyles.caption.copyWith(
                          color: theme.textTheme.bodySmall?.color,
                          fontFamily: 'monospace',
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],

            const SizedBox(height: 40),

            // Enhanced retry button with loading state
            if (widget.onRetry != null)
              Semantics(
                button: true,
                enabled: !_isRetrying,
                label: widget.buttonText ?? 'Try Again'.tr(),
                hint: 'Double tap to retry loading data',
                child: SizedBox(
                  width: double.infinity,
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    child: ElevatedButton(
                      onPressed: _isRetrying ? null : _handleRetry,
                      style: ElevatedButton.styleFrom(
                        backgroundColor:
                            _isRetrying
                                ? AppColors.blue.withValues(alpha: 0.6)
                                : AppColors.blue,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        elevation: _isRetrying ? 0 : 2,
                      ),
                      child:
                          _isRetrying
                              ? Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  SizedBox(
                                    width: 20,
                                    height: 20,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      valueColor:
                                          const AlwaysStoppedAnimation<Color>(
                                            Colors.white,
                                          ),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Text(
                                    'Retrying...'.tr(),
                                    style: AppTextStyles.body1.copyWith(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w600,
                                      fontSize: 16,
                                    ),
                                  ),
                                ],
                              )
                              : Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  const Icon(Icons.refresh_rounded, size: 20),
                                  const SizedBox(width: 8),
                                  Text(
                                    widget.buttonText ?? 'Try Again'.tr(),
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
                ),
              ),
          ],
        ),
      ),
    );
  }
}
