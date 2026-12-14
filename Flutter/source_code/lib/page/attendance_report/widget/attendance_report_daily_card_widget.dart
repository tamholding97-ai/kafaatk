import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

class AttendanceReportDailyCardWidget extends StatelessWidget {
  final String? monthDate;
  final String? startDateTimes;
  final String? endDateTimes;
  final String? workingTime;
  final Color workingTimeFontColor;

  const AttendanceReportDailyCardWidget({
    super.key,
    this.monthDate,
    this.startDateTimes,
    this.endDateTimes,
    this.workingTime,
    required this.workingTimeFontColor,
  });

  @override
  Widget build(BuildContext context) {
    final isSmallScreen = MediaQuery.of(context).size.width < 360;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Date Header
        Padding(
          padding: const EdgeInsets.only(left: 4, bottom: 12),
          child: Text(
            monthDate ?? '',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w600,
              color: Theme.of(context).textTheme.titleMedium?.color,
              letterSpacing: 0.3,
            ),
          ),
        ),

        // Main Card
        AppCard(
          padding: EdgeInsets.all(isSmallScreen ? 16 : 20),
          child: Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(16),
              color: Colors.transparent,
            ),
            child: LayoutBuilder(
              builder: (context, constraints) {
                final isVerySmallScreen = constraints.maxWidth < 320;

                if (isVerySmallScreen) {
                  // Stack vertically on very small screens
                  return Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildTimeInfoRow(
                        context,
                        AppImages.startTime,
                        'startTime'.tr(),
                        startDateTimes ?? '',
                        isSmallScreen: true,
                      ),
                      const SizedBox(height: 16),
                      _buildTimeInfoRow(
                        context,
                        AppImages.endTime,
                        'endTime'.tr(),
                        endDateTimes ?? '',
                        isSmallScreen: true,
                      ),
                      const SizedBox(height: 16),
                      _buildWorkingTimeSection(
                        context,
                        workingTime ?? '',
                        isSmallScreen: true,
                      ),
                    ],
                  );
                }

                // Horizontal layout for larger screens
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: _buildTimeInfoCard(
                            context,
                            AppImages.startTime,
                            'startTime'.tr(),
                            startDateTimes ?? '',
                            Colors.green,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _buildTimeInfoCard(
                            context,
                            AppImages.endTime,
                            'endTime'.tr(),
                            endDateTimes ?? '',
                            Colors.red,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    _buildWorkingTimeSection(context, workingTime ?? ''),
                  ],
                );
              },
            ),
          ),
        ),
      ],
    );
  }

  /// Builds a professional time information card
  Widget _buildTimeInfoCard(
    BuildContext context,
    String iconAsset,
    String label,
    String value,
    Color accentColor,
  ) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            accentColor.withValues(alpha: 0.10),
            accentColor.withValues(alpha: 0.02),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: accentColor.withValues(alpha: 0.2),
          width: 1.5,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: accentColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Image.asset(
                  iconAsset,
                  width: 18,
                  height: 18,
                  color: accentColor,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: Theme.of(context).textTheme.bodySmall?.color,
                    letterSpacing: 0.2,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            value,
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              color: Theme.of(context).textTheme.bodyLarge?.color,
              letterSpacing: 0.5,
            ),
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }

  /// Builds a time info row for small screens
  Widget _buildTimeInfoRow(
    BuildContext context,
    String iconAsset,
    String label,
    String value, {
    bool isSmallScreen = false,
  }) {
    final accentColor =
        iconAsset == AppImages.startTime ? Colors.green : Colors.red;

    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      padding: EdgeInsets.all(isSmallScreen ? 14 : 16),
      decoration: BoxDecoration(
        color: isDarkMode ? theme.cardColor : AppColors.containerBackground,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: accentColor.withValues(alpha: 0.2),
          width: 1.5,
        ),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: accentColor.withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Image.asset(
              iconAsset,
              width: 20,
              height: 20,
              color: accentColor,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: Theme.of(context).textTheme.bodySmall?.color,
                    letterSpacing: 0.2,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: Theme.of(context).textTheme.bodyLarge?.color,
                    letterSpacing: 0.5,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Builds the working time section
  Widget _buildWorkingTimeSection(
    BuildContext context,
    String value, {
    bool isSmallScreen = false,
  }) {
    return Container(
      padding: EdgeInsets.all(isSmallScreen ? 16 : 20),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            workingTimeFontColor.withValues(alpha: 0.05),
            workingTimeFontColor.withValues(alpha: 0.02),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: workingTimeFontColor.withValues(alpha: 0.09),
          width: 1.5,
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: workingTimeFontColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  Icons.access_time_rounded,
                  color: workingTimeFontColor,
                  size: 22,
                ),
              ),
              const SizedBox(width: 14),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'workingTime'.tr(),
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: Theme.of(context).textTheme.bodySmall?.color,
                      letterSpacing: 0.2,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    value,
                    style: TextStyle(
                      fontSize: isSmallScreen ? 16 : 18,
                      fontWeight: FontWeight.w700,
                      color: workingTimeFontColor,
                      letterSpacing: 0.5,
                    ),
                  ),
                ],
              ),
            ],
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
            decoration: BoxDecoration(
              color: workingTimeFontColor.withValues(alpha: 0.2),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Icon(
              Icons.check_circle_rounded,
              color: workingTimeFontColor,
              size: 18,
            ),
          ),
        ],
      ),
    );
  }
}
