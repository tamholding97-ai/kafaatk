import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/models/attendance_report/attendance_report_model.dart';

class TimeInfo {
  String timeSubTitle;
  int days;
  Color subTitleColor;

  TimeInfo({
    required this.days,
    required this.timeSubTitle,
    required this.subTitleColor,
  });
}

class MonthlyReportLogWidget extends StatelessWidget {
  final String title;
  final String? subTitle;
  final String? trailTitle;
  final MonthlyAttendanceData? monthlyData;

  const MonthlyReportLogWidget({
    super.key,
    required this.title,
    this.subTitle,
    this.trailTitle,
    this.monthlyData,
  });

  List<TimeInfo> get timeInfoLog => [
    TimeInfo(
      days: monthlyData?.workingDays ?? 0,
      timeSubTitle: "workingDays".tr(),
      subTitleColor: AppColors.containerColor,
    ),
    TimeInfo(
      days: monthlyData?.leftEarly ?? 0,
      timeSubTitle: "early_check_out".tr(),
      subTitleColor: Color(0xFF16B274),
    ),
    TimeInfo(
      days: monthlyData?.late ?? 0,
      timeSubTitle: "late_arrival".tr(),
      subTitleColor: Color(0xFFCD4040),
    ),
    TimeInfo(
      days: monthlyData?.onTime ?? 0,
      timeSubTitle: "on_time".tr(),
      subTitleColor: Color(0xFF16B274),
    ),
    TimeInfo(
      days: monthlyData?.leftLater ?? 0,
      timeSubTitle: "left_later".tr(),
      subTitleColor: Color(0xFFCD4040),
    ),
    TimeInfo(
      days: monthlyData?.leftTimely ?? 0,
      timeSubTitle: "left_timely".tr(),
      subTitleColor: Color(0xFFFF991A),
    ),
    TimeInfo(
      days: monthlyData?.onLeave ?? 0,
      timeSubTitle: "on_leave".tr(),
      subTitleColor: Color(0xFFCD4040),
    ),
    TimeInfo(
      days: monthlyData?.absent ?? 0,
      timeSubTitle: "absent".tr(),
      subTitleColor: Color(0xFFFF991A),
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              spacing: 1,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppTextStyles.heading3),
                if (subTitle?.isNotEmpty ?? false)
                  Text(subTitle!, style: AppTextStyles.body3),
              ],
            ),
            Text(trailTitle ?? "", style: AppTextStyles.body3),
          ],
        ),
        SizedBox(height: 12),
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: EdgeInsets.all(
            MediaQuery.of(context).size.width < 360 ? 12 : 20,
          ),
          child: LayoutBuilder(
            builder: (context, constraints) {
              final isSmallScreen = constraints.maxWidth < 320;
              final spacing = constraints.maxWidth < 360 ? 8.0 : 16.0;

              return GridView.builder(
                padding: EdgeInsets.zero,
                physics: const NeverScrollableScrollPhysics(),
                shrinkWrap: true,
                itemCount: timeInfoLog.length,
                gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(
                  // Replaces the 2-or-3 branch: one rule that also holds at
                  // 1200px, where "3" was never the right answer.
                  maxCrossAxisExtent: isSmallScreen ? 140 : 120,
                  crossAxisSpacing: spacing,
                  mainAxisSpacing: 10,
                  childAspectRatio: isSmallScreen ? 1.8 : 1.5,
                ),
                itemBuilder: (context, index) {
                  return Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      AppCard(
                        radiuss: BorderRadius.circular(30),
                        padding: const EdgeInsets.symmetric(vertical: 8),
                        child: Center(
                          child: Text(
                            "${timeInfoLog[index].days} Days ",
                            style: AppTextStyles.buttonText2,
                            textAlign: TextAlign.center,
                          ),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Flexible(
                        child: Text(
                          timeInfoLog[index].timeSubTitle,
                          style: AppTextStyles.caption.copyWith(
                            color: timeInfoLog[index].subTitleColor,
                            fontSize: 14,
                          ),
                          textAlign: TextAlign.center,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  );
                },
              );
            },
          ),
        ),
      ],
    );
  }
}
