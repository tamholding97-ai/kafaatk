import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';

/// Professional shimmer loading widget for leave summary cards
class LeaveSummaryShimmer extends StatelessWidget {
  const LeaveSummaryShimmer({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return AppCard(
      width: double.infinity,
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Shimmer.fromColors(
        baseColor:
            isDarkMode
                ? Colors.grey.shade800
                : AppColors.lightGrey.withValues(alpha: 0.5),
        highlightColor:
            isDarkMode
                ? Colors.grey.shade600
                : Colors.white.withValues(alpha: 0.9),
        period: const Duration(milliseconds: 1500),
        direction: ShimmerDirection.ltr,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          spacing: AppSpacing.newSm,
          children: [
            // Apply Date shimmer - Title and value
            _buildShimmerRow(
              isDarkMode: isDarkMode,
              titleWidth: 100,
              valueWidth: 120,
            ),
            // Leave Type shimmer
            _buildShimmerRow(
              isDarkMode: isDarkMode,
              titleWidth: 90,
              valueWidth: 110,
            ),
            // Leave Duration shimmer
            _buildShimmerRow(
              isDarkMode: isDarkMode,
              titleWidth: 125,
              valueWidth: 160,
            ),
            // Days shimmer
            _buildShimmerRow(
              isDarkMode: isDarkMode,
              titleWidth: 50,
              valueWidth: 35,
            ),
            // Status badge shimmer with proper styling
            Container(
              width: 85,
              height: 28,
              decoration: BoxDecoration(
                color: isDarkMode ? Colors.grey.shade700 : Colors.white,
                borderRadius: BorderRadius.circular(6),
              ),
            ),
          ],
        ),
      ),
    );
  }

  /// Builds a shimmer row for title-value pairs
  Widget _buildShimmerRow({
    required bool isDarkMode,
    required double titleWidth,
    required double valueWidth,
  }) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        // Title shimmer
        Container(
          width: titleWidth,
          height: 16,
          decoration: BoxDecoration(
            color: isDarkMode ? Colors.grey.shade700 : Colors.white,
            borderRadius: BorderRadius.circular(4),
          ),
        ),
        const SizedBox(width: AppSpacing.sm),
        // Value shimmer - slightly different shade for visual distinction
        Container(
          width: valueWidth,
          height: 16,
          decoration: BoxDecoration(
            color: isDarkMode ? Colors.grey.shade600 : Colors.grey.shade100,
            borderRadius: BorderRadius.circular(4),
          ),
        ),
      ],
    );
  }
}

/// Multiple shimmer items for initial loading with staggered animation
class LeaveSummaryListShimmer extends StatelessWidget {
  final int itemCount;

  const LeaveSummaryListShimmer({super.key, this.itemCount = 5});

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: AppSpacing.newSm,
      children: List.generate(
        itemCount,
        (index) => TweenAnimationBuilder<double>(
          duration: Duration(milliseconds: 300 + (index * 50)),
          tween: Tween(begin: 0.0, end: 1.0),
          curve: Curves.easeOut,
          builder: (context, value, child) {
            return Opacity(
              opacity: value,
              child: Transform.translate(
                offset: Offset(0, 10 * (1 - value)),
                child: child,
              ),
            );
          },
          child: const LeaveSummaryShimmer(),
        ),
      ),
    );
  }
}
