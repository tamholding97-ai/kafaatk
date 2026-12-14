import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/common_widgets/shimmer_loading.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class TimeWidget extends StatelessWidget {
  final String? checkInTime;
  final String? workingTime;
  final bool isLoading;
  final String? liveWorkingTime;
  final String? firstLabel;
  final String? secondLabel;
  final String? firstIcon;
  final String? secondIcon;
  final bool isTimeFormat;

  const TimeWidget({
    super.key,
    this.checkInTime,
    this.workingTime,
    this.isLoading = false,
    this.liveWorkingTime,
    this.firstLabel,
    this.secondLabel,
    this.firstIcon,
    this.secondIcon,
    this.isTimeFormat = true,
  });

  String? _formatWorkingTimeWithSeconds(String? workingTime) {
    if (workingTime == null || workingTime.isEmpty) return null;

    // If isTimeFormat is false, return the value as is (for non-time values like counts)
    if (!isTimeFormat) return workingTime;

    // Return the value as-is without adding "0s"
    return workingTime;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AppCard(
      radiuss: BorderRadius.circular(8),
      padding: const EdgeInsets.only(left: 16.0),
      child: ShimmerLoading(
        isLoading: isLoading,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Row(
              mainAxisSize: MainAxisSize.max,
              children: [
                isDarkMode
                    ? ColorFiltered(
                      colorFilter: const ColorFilter.mode(
                        Colors.white,
                        BlendMode.srcIn,
                      ),
                      child: Image(
                        image: AssetImage(
                          firstIcon ?? 'assets/app_icons/check_in.webp',
                        ),
                        width: 28,
                        height: 28,
                      ),
                    )
                    : Image(
                      image: AssetImage(
                        firstIcon ?? 'assets/app_icons/check_in.webp',
                      ),
                      width: 28,
                      height: 28,
                    ),
                const SizedBox(width: AppSpacing.sm),
                Flexible(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        firstLabel ?? 'checkInTime'.tr(),
                        style: AppTextStyles.body2.copyWith(
                          color: theme.textTheme.bodySmall?.color,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        isLoading ? "00:00" : (checkInTime ?? "--:--"),
                        style: AppTextStyles.body2.copyWith(
                          color:
                              isLoading
                                  ? Colors.transparent
                                  : theme.textTheme.bodyLarge?.color,
                          fontWeight: FontWeight.w500,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                isDarkMode
                    ? ColorFiltered(
                      colorFilter: const ColorFilter.mode(
                        Colors.white,
                        BlendMode.srcIn,
                      ),
                      child: Image(
                        image: AssetImage(
                          secondIcon ?? 'assets/app_icons/working_time.webp',
                        ),
                        width: 28,
                        height: 28,
                      ),
                    )
                    : Image(
                      image: AssetImage(
                        secondIcon ?? 'assets/app_icons/working_time.webp',
                      ),
                      width: 28,
                      height: 28,
                    ),
                const SizedBox(width: AppSpacing.sm),
                Flexible(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        secondLabel ?? 'workingTime'.tr(),
                        style: AppTextStyles.body2.copyWith(
                          color: theme.textTheme.bodySmall?.color,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                      Text(
                        isLoading
                            ? (isTimeFormat ? "0h 0m" : "0")
                            : (liveWorkingTime ??
                                _formatWorkingTimeWithSeconds(workingTime) ??
                                (isTimeFormat ? "0h 0m" : "0")),
                        style: AppTextStyles.body2.copyWith(
                          color:
                              isLoading
                                  ? Colors.transparent
                                  : theme.textTheme.bodyLarge?.color,
                          fontWeight: FontWeight.w500,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
