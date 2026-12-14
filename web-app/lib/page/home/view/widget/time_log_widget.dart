import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class TimeInfo {
  String timeSubTitle;
  int hour;
  int minute;
  bool isDays;

  TimeInfo({
    required this.minute,
    required this.hour,
    required this.timeSubTitle,
    this.isDays = false,
  });
}

class TimeLogWidget extends StatelessWidget {
  final String title;
  final String? subTitle;
  final String? trailTitle;
  final List<TimeInfo> timeInfoLog;

  const TimeLogWidget({
    super.key,
    required this.title,
    this.subTitle,
    this.trailTitle,
    required this.timeInfoLog,
  });

  // Helper method to parse time string like "2h 30m" or "00:30:00"
  static Map<String, int> parseTimeString(String? timeStr) {
    if (timeStr == null || timeStr.isEmpty) {
      return {'hour': 0, 'minute': 0};
    }

    try {
      // Handle format like "2h 30m"
      if (timeStr.contains('h') && timeStr.contains('m')) {
        final parts = timeStr.split(' ');
        int hours = 0;
        int minutes = 0;

        for (var part in parts) {
          if (part.contains('h')) {
            hours = int.tryParse(part.replaceAll('h', '')) ?? 0;
          } else if (part.contains('m')) {
            minutes = int.tryParse(part.replaceAll('m', '')) ?? 0;
          }
        }

        return {'hour': hours, 'minute': minutes};
      }

      // Handle format like "00:30:00" (HH:MM:SS)
      if (timeStr.contains(':')) {
        final parts = timeStr.split(':');
        if (parts.length >= 2) {
          int hours = int.tryParse(parts[0]) ?? 0;
          int minutes = int.tryParse(parts[1]) ?? 0;
          return {'hour': hours, 'minute': minutes};
        }
      }

      // Handle just number (assume minutes)
      final number = int.tryParse(timeStr);
      if (number != null) {
        return {'hour': number ~/ 60, 'minute': number % 60};
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('Error parsing time string: $timeStr - $e');
      }
    }

    return {'hour': 0, 'minute': 0};
  }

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
          radiuss: BorderRadius.circular(16),
          padding: EdgeInsets.all(20),
          child: GridView.builder(
            padding: EdgeInsets.symmetric(),
            physics: NeverScrollableScrollPhysics(),
            shrinkWrap: true,
            itemCount: timeInfoLog.length,
            // 120 keeps 3 across on a phone (ceil(360/120)) and simply
            // adds columns when there is room, rather than stretching three
            // tiles across a desktop.
            gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
              maxCrossAxisExtent: 120,
              crossAxisSpacing: 10,
              mainAxisSpacing: 0,
              childAspectRatio: 1.0,
            ),
            itemBuilder: (context, index) {
              return Column(
                mainAxisSize: MainAxisSize.min,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Flexible(
                    child: AppCard(
                      radiuss: BorderRadius.circular(30),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 10,
                      ),
                      child: Center(
                        child: FittedBox(
                          fit: BoxFit.scaleDown,
                          child: Text(
                            timeInfoLog[index].isDays
                                ? "${timeInfoLog[index].hour} ${timeInfoLog[index].hour == 1 ? 'Day' : 'Days'}"
                                : "${timeInfoLog[index].hour}h ${timeInfoLog[index].minute}m",
                            style: AppTextStyles.buttonText2.copyWith(
                              fontSize: 26,
                            ),
                            textAlign: TextAlign.center,
                          ),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Flexible(
                    child: Text(
                      timeInfoLog[index].timeSubTitle,
                      style: AppTextStyles.body3.copyWith(fontSize: 10),
                      textAlign: TextAlign.center,
                      overflow: TextOverflow.ellipsis,
                      maxLines: 1,
                    ),
                  ),
                ],
              );
            },
          ),
        ),
      ],
    );
  }
}
