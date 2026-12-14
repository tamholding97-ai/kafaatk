import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class ManagerResponse extends StatelessWidget {
  const ManagerResponse({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: 12,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text("managers_reasons".tr(), style: AppTextStyles.heading3),
        AppCard(
          padding: EdgeInsets.all(12),
          child: Text(
            'sample_manager_reason_text'.tr(),
            style: AppTextStyles.body3,
          ),
        ),
      ],
    );
  }
}
