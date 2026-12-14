import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class AbsentHolidayCardWidget extends StatelessWidget {
  final String? monthDate;
  final String? title;

  const AbsentHolidayCardWidget({super.key, this.monthDate, this.title});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: 16,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(monthDate ?? '22 Oct, 2025', style: AppTextStyles.body2),
        AppCard(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 17),

          child: Center(child: Text(title ?? '', style: AppTextStyles.body2)),
        ),
      ],
    );
  }
}
