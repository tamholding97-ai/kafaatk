import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class TimeLogContainer extends StatelessWidget {
  const TimeLogContainer({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      decoration: BoxDecoration(
        border: Border.all(
          color:
              isDarkMode ? Colors.white.withValues(alpha: 0.2) : Colors.white,
          width: 1,
        ),
        borderRadius: BorderRadius.circular(30),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 12),

        child: Column(
          children: [
            Text(
              '0h 0m',
              style: AppTextStyles.buttonText2.copyWith(
                color: theme.textTheme.bodyMedium?.color,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
