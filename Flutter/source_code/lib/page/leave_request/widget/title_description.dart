import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class TitleDescription extends StatelessWidget {
  final String title;
  final String description;
  const TitleDescription({
    super.key,
    required this.title,
    required this.description,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Text(
          "$title : ",
          style: AppTextStyles.body3.copyWith(
            color: Theme.of(context).textTheme.titleMedium?.color,
          ),
        ),
        Text(description, style: AppTextStyles.body3),
      ],
    );
  }
}
