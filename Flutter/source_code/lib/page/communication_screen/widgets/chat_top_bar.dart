import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class ChatTopBar extends StatelessWidget {
  final VoidCallback? audioCallTap;
  final VoidCallback? videoCAllTap;
  final String? receiverName;
  final bool isActive;
  const ChatTopBar({
    super.key,
    this.audioCallTap,
    this.videoCAllTap,
    this.isActive = false,
    this.receiverName,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.only(left: 20, right: 20, top: 16, bottom: 16),
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.transparent,
        border: Border(
          bottom: BorderSide(
            color:
                Theme.of(context).brightness == Brightness.dark
                    ? Colors.grey.shade700
                    : const Color(0xFFE8E7FE),
            width: 1,
          ),
        ),
        borderRadius: BorderRadius.only(
          bottomLeft: Radius.circular(16),
          bottomRight: Radius.circular(16),
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        spacing: 8,
        children: [
          Row(
            spacing: 8,
            children: [
              Builder(
                builder: (context) {
                  final theme = Theme.of(context);
                  final isDarkMode = theme.brightness == Brightness.dark;
                  return isDarkMode
                      ? ColorFiltered(
                        colorFilter: const ColorFilter.mode(
                          Colors.white,
                          BlendMode.srcIn,
                        ),
                        child: Image.asset(AppImages.backArrow, height: 16),
                      )
                      : Image.asset(AppImages.backArrow, height: 16);
                },
              ),
              Stack(
                children: [
                  CircleAvatar(
                    radius: 16,
                    child: Image.asset(AppImages.student1),
                  ),
                  Positioned(
                    right: 0,
                    bottom: 2,
                    child: Container(
                      height: 8,
                      width: 8,
                      decoration:
                          isActive
                              ? BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.green,
                              )
                              : BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.grey,
                              ),
                    ),
                  ),
                ],
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text("jenny_wilson".tr(), style: AppTextStyles.body2),
                  Text(
                    isActive ? "active".tr() : "inactive".tr(),
                    style: AppTextStyles.caption,
                  ),
                ],
              ),
            ],
          ),
          Row(
            spacing: 8,
            children: [
              InkWell(
                onTap: audioCallTap,
                child: AppCard(
                  padding: EdgeInsets.all(8),
                  child: Image.asset(AppImages.audioCall, height: 16),
                ),
              ),
              InkWell(
                onTap: videoCAllTap,
                child: AppCard(
                  padding: EdgeInsets.all(8),
                  child: Image.asset(AppImages.videoCall, height: 16),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
