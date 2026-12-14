import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_spacing.dart';

class ProfileShimmer extends StatelessWidget {
  const ProfileShimmer({super.key});

  @override
  Widget build(BuildContext context) {
    return Shimmer.fromColors(
      baseColor: AppColors.lightGrey.withValues(alpha: 0.3),
      highlightColor: AppColors.lightGrey.withValues(alpha: 0.1),
      period: const Duration(milliseconds: 1500),
      child: Column(
        spacing: AppSpacing.md,
        children: [
          // Top Profile Card Shimmer
          _buildTopProfileCardShimmer(),

          // Professional Info Shimmer
          _buildInfoSectionShimmer(itemCount: 9),

          // Other Info Shimmer
          _buildInfoSectionShimmer(itemCount: 5),

          // Award Widget Shimmer
          _buildAwardShimmer(),
        ],
      ),
    );
  }

  Widget _buildTopProfileCardShimmer() {
    return AppCard(
      padding: EdgeInsets.all(AppSpacing.lg),
      child: Row(
        spacing: 16,
        children: [
          // Circular avatar with progress indicator ring
          SizedBox(
            width: 95,
            height: 95,
            child: Stack(
              children: [
                Container(
                  width: 95,
                  height: 95,
                  decoration: BoxDecoration(
                    color: AppColors.lightGrey.withValues(alpha: 0.3),
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: AppColors.lightGrey.withValues(alpha: 0.5),
                      width: 5,
                    ),
                  ),
                  child: Center(
                    child: Container(
                      width: 80,
                      height: 80,
                      decoration: BoxDecoration(
                        color: Colors.grey.shade200,
                        shape: BoxShape.circle,
                      ),
                    ),
                  ),
                ),
                Positioned(
                  bottom: 0,
                  left: 18,
                  child: Container(
                    padding: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.lightGrey,
                      borderRadius: BorderRadius.circular(48),
                    ),
                    child: Container(
                      height: 10,
                      width: 30,
                      color: AppColors.lightGrey.withValues(alpha: 0.5),
                    ),
                  ),
                ),
              ],
            ),
          ),
          // Profile details
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(height: 18, width: 120, color: AppColors.lightGrey),
                SizedBox(height: 8),
                Container(height: 14, width: 100, color: AppColors.lightGrey),
                SizedBox(height: AppSpacing.md),
                Container(
                  height: 36,
                  width: 140,
                  decoration: BoxDecoration(
                    color: AppColors.lightGrey,
                    borderRadius: BorderRadius.circular(30),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoSectionShimmer({required int itemCount}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Section title
        Container(height: 16, width: 150, color: AppColors.lightGrey),
        SizedBox(height: AppSpacing.gapXl),

        // Section card
        AppCard(
          padding: EdgeInsets.all(AppSpacing.lg),
          child: Column(
            spacing: AppSpacing.md,
            children: List.generate(
              itemCount,
              (index) => _buildInfoItemShimmer(),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildInfoItemShimmer() {
    return Row(
      children: [
        // Icon
        Container(
          width: 20,
          height: 20,
          decoration: BoxDecoration(
            color: AppColors.lightGrey,
            shape: BoxShape.circle,
          ),
        ),
        SizedBox(width: 12),
        // Content
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(height: 12, width: 80, color: AppColors.lightGrey),
              SizedBox(height: 4),
              Container(
                height: 14,
                width: double.infinity,
                color: AppColors.lightGrey,
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildAwardShimmer() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(height: 16, width: 100, color: AppColors.lightGrey),
        SizedBox(height: AppSpacing.gapXl),
        AppCard(
          padding: EdgeInsets.all(AppSpacing.lg),
          child: Wrap(
            spacing: 12,
            runSpacing: 12,
            children: List.generate(
              5,
              (index) => Container(
                width: 60,
                height: 60,
                decoration: BoxDecoration(
                  color: AppColors.lightGrey,
                  shape: BoxShape.circle,
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}
