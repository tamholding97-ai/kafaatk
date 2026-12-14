import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/page/leave_request/widget/title_description.dart';

class LeaveInfoWidget extends StatelessWidget {
  const LeaveInfoWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: 16,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text("leave_info".tr(), style: AppTextStyles.heading3),
        AppCard(
          padding: EdgeInsets.all(20),
          child: Column(
            spacing: 16,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TitleDescription(
                title: "leave_type".tr(),
                description: "casual_leave".tr(),
              ),
              TitleDescription(title: "days".tr(), description: "5"),
              TitleDescription(
                title: "leave_from".tr(),
                description: "24-07-2025",
              ),
              TitleDescription(
                title: "leave_to".tr(),
                description: "31-07-2025",
              ),
              TitleDescription(
                title: "shift".tr(),
                description: "morning_shift_9_to_5".tr(),
              ),
              TitleDescription(
                title: "manager".tr(),
                description: "super_admin".tr(),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
