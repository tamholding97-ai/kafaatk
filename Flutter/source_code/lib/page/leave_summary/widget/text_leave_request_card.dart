import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class TextLeaveRequestCard extends StatelessWidget {
  final String title;
  final String subTitle;
  const TextLeaveRequestCard({
    super.key,
    required this.title,
    required this.subTitle,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Row(
      children: [
        Text(
          title,
          style: AppTextStyles.body100.copyWith(
            color: theme.textTheme.bodyMedium?.color,
          ),
        ),
        Text(
          subTitle,
          style: AppTextStyles.body100.copyWith(
            color:
                theme.textTheme.bodySmall?.color ??
                theme.textTheme.bodyMedium?.color,
          ),
        ),
      ],
    );
  }
}
