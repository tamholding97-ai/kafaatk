import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';

import '../../../../core/constants/app_images.dart';
import '../../../../core/constants/app_text_styles.dart';

class ProfileTopbar extends StatelessWidget {
  final int awardCount;

  const ProfileTopbar({super.key, this.awardCount = 0});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Text('my_profile', style: AppTextStyles.buttonText2).tr(),
        AppCard(
          radiuss: BorderRadius.circular(30),
          padding: EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          child: Row(
            spacing: 4,
            children: [
              Image.asset(AppImages.achievement, height: 18),
              Text(
                awardCount.toString().padLeft(2, '0'),
                style: AppTextStyles.heading3,
              ),
            ],
          ),
        ),
      ],
    );
  }
}
