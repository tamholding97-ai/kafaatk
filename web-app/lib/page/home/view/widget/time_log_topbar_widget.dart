import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class TimeLogTopbarWidget extends StatelessWidget {
  const TimeLogTopbarWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: 8,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text('todayTimeLog'.tr(), style: AppTextStyles.heading3),
        Text('overviewOfYourProgress'.tr(), style: AppTextStyles.body3),
      ],
    );
  }
}
