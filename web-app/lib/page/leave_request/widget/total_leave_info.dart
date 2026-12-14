import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/common_widgets/app_button.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/page/leave_summary/leave_summary.dart';

class LeaveInfo {
  String leaveSubTitle;
  int count;
  int assignsDays;

  LeaveInfo({
    required this.count,
    required this.leaveSubTitle,
    required this.assignsDays,
  });
}

class TotalLeaveWidget extends StatelessWidget {
  final String title;
  final String? subTitle;
  final String? trailTitle;
  final List<LeaveInfo> leaveInfoLog;

  const TotalLeaveWidget({
    super.key,
    required this.title,
    this.subTitle,
    this.trailTitle,
    required this.leaveInfoLog,
  });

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
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: AppTextStyles.heading3),
                if (subTitle?.isNotEmpty ?? false)
                  Text(subTitle!, style: AppTextStyles.body3),
              ],
            ),
            Text(trailTitle?.tr() ?? "", style: AppTextStyles.body3),
          ],
        ),
        SizedBox(height: 12),
        AppCard(
          padding: const EdgeInsets.all(20),
          radiuss: BorderRadius.circular(8),
          child: Column(
            spacing: 24,
            children: [
              GridView.builder(
                padding: EdgeInsets.zero,
                physics: NeverScrollableScrollPhysics(),
                shrinkWrap: true,
                itemCount: leaveInfoLog.length,
                gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 8,
                  // 3 across on a phone; more when there is room.
                  maxCrossAxisExtent: 120,
                  childAspectRatio: 1.5,
                ),
                itemBuilder: (context, index) {
                  return Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Flexible(
                        flex: 3,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 0,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            border: Border.all(color: Colors.white, width: 1),
                            borderRadius: BorderRadius.circular(30),
                          ),
                          child: Center(
                            child: FittedBox(
                              fit: BoxFit.scaleDown,
                              child: Row(
                                children: [
                                  Text(
                                    "${leaveInfoLog[index].count}/",
                                    style: AppTextStyles.buttonText2,
                                  ),
                                  Text(
                                    "${leaveInfoLog[index].assignsDays}",
                                    style: AppTextStyles.buttonText2,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                      SizedBox(height: 4),
                      Flexible(
                        flex: 2,
                        child: Text(
                          leaveInfoLog[index].leaveSubTitle,
                          style: AppTextStyles.caption,
                          textAlign: TextAlign.center,
                          overflow: TextOverflow.ellipsis,
                          maxLines: 2,
                        ),
                      ),
                    ],
                  );
                },
              ),
              AppButton(
                title: "View Leave Summary",
                backgroundColor: AppColors.containerColor,
                trailIcon: Image.asset(
                  'assets/icons/arrow_diagonal.webp',
                  height: 14,
                ),
                padding: EdgeInsets.only(top: 12, bottom: 12),
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const LeaveSummary(),
                    ),
                  );
                },
              ),
            ],
          ),
        ),
      ],
    );
  }
}
