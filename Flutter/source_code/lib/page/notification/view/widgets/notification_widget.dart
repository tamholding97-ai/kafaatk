import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class NotificationWidget extends StatelessWidget {
  final String title;
  final String subtitle;
  final String time;
  final bool seen;

  const NotificationWidget({
    super.key,
    required this.time,
    required this.title,
    required this.subtitle,
    this.seen = false,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      padding: EdgeInsets.all(16),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8),
        color:
            seen
                ? (isDarkMode
                    ? Colors.white.withValues(alpha: 0.05)
                    : AppColors.black.withValues(alpha: 0.03))
                : AppColors.blue.withValues(alpha: 0.1),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              spacing: 4,
              children: [
                Text(
                  title,
                  style: AppTextStyles.buttonText.copyWith(
                    color: theme.textTheme.titleMedium?.color,
                  ),
                ),
                Text(
                  subtitle,
                  style: AppTextStyles.caption.copyWith(
                    color: theme.textTheme.bodySmall?.color,
                  ),
                  softWrap: true,
                  overflow: TextOverflow.visible,
                ),
              ],
            ),
          ),
          Text(
            time,
            style: AppTextStyles.titleSm.copyWith(
              color: theme.textTheme.bodySmall?.color,
            ),
          ),
        ],
      ),
    );
  }
}
