import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/profile_avatar_widget.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class LeaveRequestProfileAvatar extends StatelessWidget {
  final bool accepted;

  const LeaveRequestProfileAvatar({super.key, required this.accepted});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        ProfileAvatarWidget(
          name: "Ralph Edwards",
          designation: "UI/UX Designer",
        ),
        SizedBox(height: 8),
        if (accepted)
          Container(
            padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: Color(0xFFE9F3F5),
              borderRadius: BorderRadius.circular(4),
            ),
            child: Text(
              "approved".tr(),
              style: AppTextStyles.body100.copyWith(color: Color(0xFF16B274)),
            ),
          )
        else
          Container(
            padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: Color(0xFFF7F0EE),
              borderRadius: BorderRadius.circular(4),
            ),
            child: Text(
              "pending".tr(),
              style: AppTextStyles.body100.copyWith(color: Color(0xFFF26522)),
            ),
          ),
      ],
    );
  }
}
