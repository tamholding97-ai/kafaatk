import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/data/local/shared_pref.dart';

/// Shows a tooltip overlay for first-time users to guide them on how to check in
class CheckInTooltipOverlay {
  static OverlayEntry? _overlayEntry;

  static void show({
    required BuildContext context,
    required GlobalKey targetKey,
  }) {
    if (_overlayEntry != null) return; // Already showing

    _overlayEntry = OverlayEntry(
      builder: (context) => _CheckInTooltipOverlayWidget(
        targetKey: targetKey,
        onDismiss: () => hide(),
      ),
    );

    Overlay.of(context).insert(_overlayEntry!);
  }

  static void hide() {
    _overlayEntry?.remove();
    _overlayEntry = null;
  }
}

class _CheckInTooltipOverlayWidget extends StatefulWidget {
  final GlobalKey targetKey;
  final VoidCallback onDismiss;

  const _CheckInTooltipOverlayWidget({
    required this.targetKey,
    required this.onDismiss,
  });

  @override
  State<_CheckInTooltipOverlayWidget> createState() =>
      _CheckInTooltipOverlayWidgetState();
}

class _CheckInTooltipOverlayWidgetState
    extends State<_CheckInTooltipOverlayWidget>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeAnimation;
  late Animation<double> _scaleAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      duration: const Duration(milliseconds: 300),
      vsync: this,
    );

    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(
        parent: _controller,
        curve: Curves.easeInOut,
      ),
    );

    _scaleAnimation = Tween<double>(begin: 0.8, end: 1.0).animate(
      CurvedAnimation(
        parent: _controller,
        curve: Curves.easeOutBack,
      ),
    );

    _controller.forward();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _handleDismiss() async {
    // Mark tooltip as seen
    await SharedPref.setBoolValue(
      SharedPref.keyHasSeenCheckInTooltip,
      true,
    );

    // Animate out
    await _controller.reverse();

    // Call dismiss callback
    if (mounted) {
      widget.onDismiss();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Stack(
      children: [
        // Dark overlay background
        GestureDetector(
          onTap: _handleDismiss,
          child: Container(
            color: Colors.black.withValues(alpha: 0.5),
          ),
        ),
        // Tooltip positioned near the check-in button
        _buildTooltip(context, isDarkMode),
      ],
    );
  }

  Widget _buildTooltip(BuildContext context, bool isDarkMode) {
    final RenderBox? targetBox = widget.targetKey.currentContext
        ?.findRenderObject() as RenderBox?;

    if (targetBox == null) {
      // If target is not yet rendered, show tooltip at bottom center
      return Positioned(
        bottom: 200,
        left: 20,
        right: 20,
        child: _buildTooltipContent(context, isDarkMode),
      );
    }

    final targetPosition = targetBox.localToGlobal(Offset.zero);

    // Calculate position above the button
    final tooltipLeft = 20.0;
    final tooltipTop = targetPosition.dy - 180; // Position above the button

    return Positioned(
      top: tooltipTop > 100 ? tooltipTop : 100,
      left: tooltipLeft,
      right: tooltipLeft,
      child: _buildTooltipContent(context, isDarkMode),
    );
  }

  Widget _buildTooltipContent(BuildContext context, bool isDarkMode) {
    final theme = Theme.of(context);

    return FadeTransition(
      opacity: _fadeAnimation,
      child: ScaleTransition(
        scale: _scaleAnimation,
        child: Material(
          color: Colors.transparent,
          child: Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: isDarkMode
                  ? theme.cardColor
                  : Colors.white,
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.2),
                  blurRadius: 20,
                  offset: const Offset(0, 10),
                ),
              ],
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Icon and title row
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: AppColors.containerColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Icon(
                        Icons.touch_app_rounded,
                        color: AppColors.containerColor,
                        size: 24,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        'welcome_to_app'.tr(),
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w700,
                          color: theme.textTheme.titleLarge?.color,
                        ),
                      ),
                    ),
                    IconButton(
                      icon: Icon(
                        Icons.close_rounded,
                        color: theme.textTheme.bodyMedium?.color,
                        size: 20,
                      ),
                      onPressed: _handleDismiss,
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                // Message - scrollable for longer content
                ConstrainedBox(
                  constraints: BoxConstraints(
                    maxHeight: MediaQuery.of(context).size.height * 0.4,
                  ),
                  child: SingleChildScrollView(
                    child: Text(
                      'check_in_tooltip_message'.tr(),
                      style: TextStyle(
                        fontSize: 14,
                        height: 1.6,
                        color: theme.textTheme.bodyMedium?.color,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 20),
                // Arrow pointing down
                Center(
                  child: Icon(
                    Icons.keyboard_arrow_down_rounded,
                    color: AppColors.containerColor,
                    size: 32,
                  ),
                ),
                const SizedBox(height: 12),
                // Action button
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: _handleDismiss,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.containerColor,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                      elevation: 0,
                    ),
                    child: Text(
                      'got_it'.tr(),
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
