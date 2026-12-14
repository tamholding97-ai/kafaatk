import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/offline/offline_mode_provider.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:easy_localization/easy_localization.dart';

/// A widget that displays network connectivity status
/// Can be used as a banner at the top of screens or as a floating indicator
class NetworkStatusIndicator extends StatelessWidget {
  final bool showAsBanner;
  final bool showWhenOnline;
  final Duration animationDuration;

  const NetworkStatusIndicator({
    super.key,
    this.showAsBanner = true,
    this.showWhenOnline = false,
    this.animationDuration = const Duration(milliseconds: 300),
  });

  @override
  Widget build(BuildContext context) {
    return Consumer<OfflineModeProvider>(
      builder: (context, offlineProvider, child) {
        final isOnline = offlineProvider.isOnline;

        // Hide when online if showWhenOnline is false
        if (isOnline && !showWhenOnline) {
          return const SizedBox.shrink();
        }

        return AnimatedSlide(
          duration: animationDuration,
          curve: Curves.easeInOut,
          offset: isOnline ? const Offset(0, -1) : Offset.zero,
          child: AnimatedOpacity(
            duration: animationDuration,
            opacity: isOnline ? 0.0 : 1.0,
            child: _buildIndicator(context, isOnline),
          ),
        );
      },
    );
  }

  Widget _buildIndicator(BuildContext context, bool isOnline) {
    if (showAsBanner) {
      return _buildBanner(context, isOnline);
    } else {
      return _buildFloatingIndicator(context, isOnline);
    }
  }

  Widget _buildBanner(BuildContext context, bool isOnline) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      color: isOnline ? AppColors.approvedTextColor : AppColors.errorColor,
      child: SafeArea(
        bottom: false,
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              isOnline ? Icons.wifi_rounded : Icons.wifi_off_rounded,
              color: Colors.white,
              size: 20,
            ),
            const SizedBox(width: 8),
            Flexible(
              child: Text(
                isOnline
                    ? 'Connected to Internet'.tr()
                    : 'No Internet Connection'.tr(),
                style: AppTextStyles.body2.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w600,
                ),
                textAlign: TextAlign.center,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFloatingIndicator(BuildContext context, bool isOnline) {
    return Positioned(
      top: MediaQuery.of(context).padding.top + 8,
      right: 16,
      child: Material(
        elevation: 4,
        borderRadius: BorderRadius.circular(20),
        color: isOnline ? AppColors.approvedTextColor : AppColors.errorColor,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                isOnline ? Icons.wifi_rounded : Icons.wifi_off_rounded,
                color: Colors.white,
                size: 16,
              ),
              const SizedBox(width: 6),
              Text(
                isOnline ? 'Online'.tr() : 'Offline'.tr(),
                style: AppTextStyles.caption.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// A compact network status chip that can be embedded in app bars
class NetworkStatusChip extends StatelessWidget {
  const NetworkStatusChip({super.key});

  @override
  Widget build(BuildContext context) {
    return Consumer<OfflineModeProvider>(
      builder: (context, offlineProvider, child) {
        if (offlineProvider.isOnline) {
          return const SizedBox.shrink();
        }

        return Semantics(
          label: 'No Internet Connection'.tr(),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: AppColors.errorColor,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(
                  Icons.wifi_off_rounded,
                  color: Colors.white,
                  size: 14,
                ),
                const SizedBox(width: 4),
                Text(
                  'Offline'.tr(),
                  style: AppTextStyles.caption.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w600,
                    fontSize: 11,
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
