import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/responsive/directory_grid_metrics.dart';

class EmployeeDirectoryShimmerGrid extends StatelessWidget {
  final double? ratio;

  const EmployeeDirectoryShimmerGrid({super.key, this.ratio});

  @override
  Widget build(BuildContext context) {
    return GridView.builder(
      itemCount: 8,
      padding: EdgeInsets.zero,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      // Must stay in step with EmployeeDirectoryCard's grid below, or the
      // layout jumps when the shimmer is replaced by real cards.
      gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(
        maxCrossAxisExtent: directoryCardExtent,
        crossAxisSpacing: 12,
        mainAxisSpacing: 12,
        childAspectRatio: ratio ?? 0.72,
      ),
      itemBuilder: (context, index) {
        return const EmployeeDirectoryShimmerCard();
      },
    );
  }
}

class EmployeeDirectoryShimmerCard extends StatelessWidget {
  const EmployeeDirectoryShimmerCard({super.key});

  @override
  Widget build(BuildContext context) {
    return Shimmer.fromColors(
      baseColor: AppColors.lightGrey.withValues(alpha: 0.3),
      highlightColor: AppColors.lightGrey.withValues(alpha: 0.1),
      period: const Duration(milliseconds: 1500),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.lightGrey.withValues(alpha: 0.3),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: AppColors.lightGrey.withValues(alpha: 0.5),
            width: 1,
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.03),
              blurRadius: 6,
              offset: Offset(0, 2),
            ),
          ],
        ),
        padding: EdgeInsets.all(10),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            // Avatar with outer ring
            Stack(
              alignment: Alignment.bottomRight,
              children: [
                Container(
                  width: 66,
                  height: 66,
                  decoration: BoxDecoration(
                    color: AppColors.lightGrey,
                    shape: BoxShape.circle,
                  ),
                  child: Center(
                    child: Container(
                      width: 60,
                      height: 60,
                      decoration: BoxDecoration(
                        color: AppColors.lightGrey,
                        shape: BoxShape.circle,
                      ),
                    ),
                  ),
                ),
                Positioned(
                  right: 2,
                  bottom: 4,
                  child: Container(
                    width: 15,
                    height: 15,
                    decoration: BoxDecoration(
                      color: AppColors.lightGrey,
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: AppColors.lightGrey.withValues(alpha: 0.3),
                        width: 2,
                      ),
                    ),
                  ),
                ),
              ],
            ),
            SizedBox(height: 6),
            // Status badge placeholder
            Container(
              height: 22,
              padding: EdgeInsets.symmetric(horizontal: 8),
              decoration: BoxDecoration(
                color: AppColors.lightGrey,
                borderRadius: BorderRadius.circular(4),
              ),
              width: 72,
            ),
            SizedBox(height: 8),
            // Name line
            Container(height: 16, width: 120, color: AppColors.lightGrey),
            // Designation line
            SizedBox(height: 4),
            Container(height: 12, width: 90, color: AppColors.lightGrey),
            SizedBox(height: 6),
            Container(
              height: 1,
              color: AppColors.lightGrey.withValues(alpha: 0.4),
            ),
            SizedBox(height: 6),
            // Action icons placeholders
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  width: 18,
                  height: 18,
                  decoration: BoxDecoration(
                    color: AppColors.lightGrey,
                    shape: BoxShape.circle,
                  ),
                ),
                SizedBox(width: 12),
                Container(
                  width: 18,
                  height: 18,
                  decoration: BoxDecoration(
                    color: AppColors.lightGrey,
                    shape: BoxShape.circle,
                  ),
                ),
                SizedBox(width: 12),
                Container(
                  width: 18,
                  height: 18,
                  decoration: BoxDecoration(
                    color: AppColors.lightGrey,
                    shape: BoxShape.circle,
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
