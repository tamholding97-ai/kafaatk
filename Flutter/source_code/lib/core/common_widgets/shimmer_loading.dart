import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

class ShimmerLoading extends StatelessWidget {
  final Widget child;
  final bool isLoading;

  const ShimmerLoading({
    super.key,
    required this.child,
    required this.isLoading,
  });

  @override
  Widget build(BuildContext context) {
    if (!isLoading) return child;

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
      child: child,
    );
  }
}

class ShimmerBox extends StatelessWidget {
  final double width;
  final double height;
  final BorderRadius? borderRadius;

  const ShimmerBox({
    super.key,
    required this.width,
    required this.height,
    this.borderRadius,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: isDarkMode ? Colors.grey.shade800 : AppColors.lightGrey,
        borderRadius: borderRadius ?? BorderRadius.circular(8),
      ),
    );
  }
}

class HomeScreenShimmer extends StatelessWidget {
  const HomeScreenShimmer({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SizedBox(height: 20),

            // Top Bar Shimmer
            Row(
              children: [
                const ShimmerBox(
                  width: 42,
                  height: 42,
                  borderRadius: BorderRadius.all(Radius.circular(21)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const ShimmerBox(width: 120, height: 14),
                      const SizedBox(height: 8),
                      const ShimmerBox(width: 100, height: 18),
                    ],
                  ),
                ),
                const ShimmerBox(width: 30, height: 30),
              ],
            ),

            const SizedBox(height: 24),

            // Attendance Action Bar Shimmer
            Container(
              padding: const EdgeInsets.all(3),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? Colors.grey.shade800.withValues(alpha: 0.5)
                        : AppColors.lightGrey.withValues(alpha: 0.3),
                borderRadius: BorderRadius.circular(24),
              ),
              child: const ShimmerBox(width: double.infinity, height: 40),
            ),

            const SizedBox(height: 8),

            // Time Widget Row Shimmer
            Row(
              children: [
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color:
                          isDarkMode
                              ? Colors.grey.shade800.withValues(alpha: 0.5)
                              : AppColors.lightGrey.withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            const ShimmerBox(width: 24, height: 24),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const ShimmerBox(width: 80, height: 12),
                                  const SizedBox(height: 4),
                                  const ShimmerBox(width: 60, height: 14),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            const ShimmerBox(width: 24, height: 24),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const ShimmerBox(width: 80, height: 12),
                                  const SizedBox(height: 4),
                                  const ShimmerBox(width: 60, height: 14),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color:
                          isDarkMode
                              ? Colors.grey.shade800.withValues(alpha: 0.5)
                              : AppColors.lightGrey.withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        ShimmerBox(width: 60, height: 60),
                        SizedBox(height: 8),
                        ShimmerBox(width: 80, height: 12),
                      ],
                    ),
                  ),
                ),
              ],
            ),

            const SizedBox(height: 24),

            // Time Log Widget Shimmer
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? Colors.grey.shade800.withValues(alpha: 0.5)
                        : AppColors.lightGrey.withValues(alpha: 0.3),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const ShimmerBox(width: 100, height: 16),
                      const ShimmerBox(width: 80, height: 12),
                    ],
                  ),
                  const SizedBox(height: 16),
                  GridView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    gridDelegate:
                        const SliverGridDelegateWithFixedCrossAxisCount(
                          crossAxisCount: 2,
                          childAspectRatio: 1.2,
                          crossAxisSpacing: 12,
                          mainAxisSpacing: 12,
                        ),
                    itemCount: 4,
                    itemBuilder: (context, index) {
                      return Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color:
                              isDarkMode
                                  ? Colors.grey.shade700.withValues(alpha: 0.5)
                                  : AppColors.lightGrey.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const ShimmerBox(width: 30, height: 20),
                            const SizedBox(height: 8),
                            const ShimmerBox(width: 60, height: 12),
                          ],
                        ),
                      );
                    },
                  ),
                ],
              ),
            ),

            const SizedBox(height: 24),

            // Month Report Shimmer
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color:
                    isDarkMode
                        ? Colors.grey.shade800.withValues(alpha: 0.5)
                        : AppColors.lightGrey.withValues(alpha: 0.3),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const ShimmerBox(width: 100, height: 16),
                      const ShimmerBox(width: 80, height: 12),
                    ],
                  ),
                  const SizedBox(height: 16),
                  GridView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    gridDelegate:
                        const SliverGridDelegateWithFixedCrossAxisCount(
                          crossAxisCount: 2,
                          childAspectRatio: 1.2,
                          crossAxisSpacing: 12,
                          mainAxisSpacing: 12,
                        ),
                    itemCount: 4,
                    itemBuilder: (context, index) {
                      return Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color:
                              isDarkMode
                                  ? Colors.grey.shade700.withValues(alpha: 0.5)
                                  : AppColors.lightGrey.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const ShimmerBox(width: 30, height: 20),
                            const SizedBox(height: 8),
                            const ShimmerBox(width: 60, height: 12),
                          ],
                        ),
                      );
                    },
                  ),
                ],
              ),
            ),

            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }
}
