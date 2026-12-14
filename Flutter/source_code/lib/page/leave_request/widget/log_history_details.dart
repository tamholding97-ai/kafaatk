import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:timelines_plus/timelines_plus.dart';

class LogHistoryList {
  final String date;
  final String time;
  final String status;
  final String statusDetails;

  LogHistoryList({
    required this.date,
    required this.time,
    required this.status,
    required this.statusDetails,
  });
}

class LogHistoryDetails extends StatelessWidget {
  const LogHistoryDetails({super.key});

  @override
  Widget build(BuildContext context) {
    List<LogHistoryList> logTime = [
      LogHistoryList(
        date: "19-05-2025",
        time: "10:00 AM",
        status: 'applied_for_leave'.tr(),
        statusDetails: 'leave_request_submitted_short'.tr(),
      ),
      LogHistoryList(
        date: "19-05-2025",
        time: "10:00 AM",
        status: 'pending_review'.tr(),
        statusDetails: 'leave_request_pending'.tr(),
      ),
      LogHistoryList(
        date: "19-05-2025",
        time: "10:00 AM",
        status: 'approved'.tr(),
        statusDetails: 'leave_request_approved'.tr(),
      ),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text("log_history".tr(), style: AppTextStyles.heading3),
        SizedBox(height: 12),
        AppCard(
          padding: EdgeInsets.all(16),
          child: FixedTimeline.tileBuilder(
            theme: TimelineThemeData(
              connectorTheme: ConnectorThemeData(
                color: Colors.black12,
                thickness: 2,
              ),
              nodePosition: 0.3,
            ),
            builder: TimelineTileBuilder.connected(
              contentsAlign: ContentsAlign.reverse,
              itemExtent: 55,
              oppositeContentsBuilder: (context, index) {
                final log = logTime[index];
                return Padding(
                  padding: const EdgeInsets.only(left: 16, top: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        log.status,
                        style: AppTextStyles.body100.copyWith(
                          color: Colors.black,
                        ),
                      ),
                      SizedBox(height: 4),
                      Text(
                        log.statusDetails,
                        style: AppTextStyles.caption.copyWith(
                          color: Colors.black54,
                        ),
                      ),
                    ],
                  ),
                );
              },
              contentsBuilder: (context, index) {
                final log = logTime[index];
                return Padding(
                  padding: const EdgeInsets.only(right: 16.0, top: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        log.time,
                        style: AppTextStyles.body100.copyWith(
                          color: Colors.black,
                        ),
                      ),
                      SizedBox(height: 4),
                      Text(
                        log.date,
                        style: AppTextStyles.caption.copyWith(
                          color: Colors.black54,
                        ),
                      ),
                    ],
                  ),
                );
              },
              connectorBuilder: (context, index, connectorType) {
                return DashedLineConnector(color: Colors.black12, thickness: 2);
              },
              indicatorBuilder: (context, index) {
                return Image.asset(AppImages.indicatorIcon, height: 14);
              },
              itemCount: logTime.length,
            ),
          ),
        ),
      ],
    );
  }
}
