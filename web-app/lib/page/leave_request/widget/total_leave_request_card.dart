import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class LeaveRequestInfo {
  String title;
  String designation;
  String applicationDays;

  LeaveRequestInfo({
    required this.title,
    required this.designation,
    required this.applicationDays,
  });
}

class TotalLeaveRequestCard extends StatelessWidget {
  final String title;
  final String designation;
  final String applicationDays;

  const TotalLeaveRequestCard({
    super.key,
    required this.title,
    required this.designation,
    required this.applicationDays,
  });

  static final List<LeaveRequestInfo> leaveRequestInfo = [
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
    LeaveRequestInfo(
      title: "Ralph Edwards",
      designation: "UI/UX Designer",
      applicationDays: "2 Days",
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      radiuss: BorderRadius.circular(8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            spacing: 8,
            children: [
              CircleAvatar(radius: 30, child: Image.asset(AppImages.student)),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: AppTextStyles.body2),
                  Text(designation, style: AppTextStyles.caption),
                  Row(
                    spacing: 4,
                    children: [
                      Container(
                        decoration: BoxDecoration(color: Color(0xFFF0F0FE)),
                        padding: EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        child: Text(
                          "sick".tr(),
                          style: AppTextStyles.body100.copyWith(
                            color: Color(0xFF7A64FF),
                          ),
                        ),
                      ),
                      Container(
                        decoration: BoxDecoration(color: Color(0xFFEAF3F5)),
                        padding: EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        child: Text(
                          "approved".tr(),
                          style: AppTextStyles.body100.copyWith(
                            color: Color(0xFF26B274),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
          Column(
            spacing: 8,
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Container(
                padding: EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(4),
                  border: Border.all(color: Color(0xFF7A64FF), width: 1),
                ),
                child: Row(
                  children: [
                    Image.asset(AppImages.eye, height: 14),
                    Text("view".tr(), style: AppTextStyles.body2),
                  ],
                ),
              ),
              Text(applicationDays, style: AppTextStyles.body100),
            ],
          ),
        ],
      ),
    );
  }
}
