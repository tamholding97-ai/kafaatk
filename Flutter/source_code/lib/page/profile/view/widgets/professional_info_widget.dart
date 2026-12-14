import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/models/profile_info/profile_info_model.dart';
import 'icon_title_info_widget.dart';

class ProfessionalInfoWidget extends StatelessWidget {
  final ProfileInfo profileInfo;
  final Color? backgroundColor;

  const ProfessionalInfoWidget({
    super.key,
    required this.profileInfo,
    this.backgroundColor,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text("professional_info".tr(), style: AppTextStyles.heading3),
        SizedBox(height: AppSpacing.gapXl),
        AppCard(
          padding: EdgeInsets.all(AppSpacing.lg),
          child: Column(
            spacing: AppSpacing.md,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconTitleInfoWidget(
                icon: AppImages.mail,
                title: "mail".tr(),
                info: profileInfo.email ?? "not_available".tr(),
              ),
              IconTitleInfoWidget(
                icon: AppImages.phone,
                title: "phone".tr(),
                info: profileInfo.phone ?? "not_available".tr(),
              ),
              IconTitleInfoWidget(
                icon: AppImages.joined,
                title: "joined".tr(),
                info:
                    profileInfo.joiningDate != null
                        ? DateFormat(
                          'dd-MMM-yyyy',
                        ).format(profileInfo.joiningDate!)
                        : 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.employeeStatus,
                title: "employee_status".tr(),
                info: profileInfo.jobType ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.designation,
                title: "designation".tr(),
                info: profileInfo.designation ?? "not_available".tr(),
              ),
              IconTitleInfoWidget(
                icon: AppImages.reporting,
                title: "reporting_to".tr(),
                info: profileInfo.manager ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.payroll,
                title: "payroll_type".tr(),
                info: profileInfo.payrollType ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.shift,
                title: "duty_schedule".tr(),
                info: profileInfo.dutySchedule ?? 'N/A',
              ),
            ],
          ),
        ),
      ],
    );
  }
}
