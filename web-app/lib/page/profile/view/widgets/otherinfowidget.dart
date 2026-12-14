import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/models/profile_info/profile_info_model.dart';

import 'icon_title_info_widget.dart';

class OtherInfoWidget extends StatelessWidget {
  final ProfileInfo profileInfo;
  final Color? backgroundColor;

  const OtherInfoWidget({
    super.key,
    required this.profileInfo,
    this.backgroundColor,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: AppSpacing.gapXxl,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text("other_info".tr(), style: AppTextStyles.heading3),
        AppCard(
          padding: EdgeInsets.all(AppSpacing.lg),
          child: Column(
            spacing: AppSpacing.md,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconTitleInfoWidget(
                icon: AppImages.gender,
                title: "gender".tr(),
                info: profileInfo.gender ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.blood,
                title: "blood_group".tr(),
                info: profileInfo.bloodGroup ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.nationality,
                title: "nationality".tr(),
                info: profileInfo.country ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.religion,
                title: "religion".tr(),
                info: profileInfo.religion ?? 'N/A',
              ),
              IconTitleInfoWidget(
                icon: AppImages.location,
                title: "location".tr(),
                info: profileInfo.address ?? 'N/A',
              ),
            ],
          ),
        ),
      ],
    );
  }
}
