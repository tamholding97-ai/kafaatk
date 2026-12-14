import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

/// Shimmer loading widget for notification cards
class NotificationShimmer extends StatelessWidget {
  const NotificationShimmer({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Shimmer.fromColors(
      baseColor:
          isDarkMode
              ? Colors.grey.shade800
              : AppColors.lightGrey.withValues(alpha: 0.3),
      highlightColor:
          isDarkMode
              ? Colors.grey.shade700
              : AppColors.lightGrey.withValues(alpha: 0.1),
      period: const Duration(milliseconds: 1500),
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: theme.cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color:
                isDarkMode
                    ? Colors.grey.shade700
                    : AppColors.lightGrey.withValues(alpha: 0.3),
            width: 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                // Icon shimmer
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: isDarkMode ? Colors.grey.shade700 : Colors.white,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Title shimmer
                      Container(
                        width: double.infinity,
                        height: 16,
                        decoration: BoxDecoration(
                          color:
                              isDarkMode ? Colors.grey.shade700 : Colors.white,
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                      const SizedBox(height: 8),
                      // Subtitle shimmer
                      Container(
                        width: 150,
                        height: 12,
                        decoration: BoxDecoration(
                          color:
                              isDarkMode ? Colors.grey.shade700 : Colors.white,
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            // Message shimmer
            Container(
              width: double.infinity,
              height: 14,
              decoration: BoxDecoration(
                color: isDarkMode ? Colors.grey.shade700 : Colors.white,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            const SizedBox(height: 6),
            Container(
              width: 200,
              height: 14,
              decoration: BoxDecoration(
                color: isDarkMode ? Colors.grey.shade700 : Colors.white,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            const SizedBox(height: 12),
            // Date shimmer
            Container(
              width: 100,
              height: 12,
              decoration: BoxDecoration(
                color: isDarkMode ? Colors.grey.shade700 : Colors.white,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Multiple shimmer items for initial loading
class NotificationListShimmer extends StatelessWidget {
  final int itemCount;

  const NotificationListShimmer({super.key, this.itemCount = 5});

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
      padding: const EdgeInsets.only(bottom: 20),
      itemCount: itemCount,
      itemBuilder: (context, index) => const NotificationShimmer(),
    );
  }
}
