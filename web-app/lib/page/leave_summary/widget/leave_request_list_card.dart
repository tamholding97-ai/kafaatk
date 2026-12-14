import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/page/leave_summary/widget/text_leave_request_card.dart';

class LeaveRequestListCard extends StatelessWidget {
  final String applyDate;
  final String leaveType;
  final String leaveDuration;
  final String days;
  final String status;

  const LeaveRequestListCard({
    super.key,
    required this.applyDate,
    required this.leaveType,
    required this.leaveDuration,
    required this.days,
    required this.status,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    Color containerColor;
    Color textColor;

    switch (status.toLowerCase()) {
      case 'approved':
        containerColor =
            isDarkMode
                ? AppColors.approvedTextColor.withValues(alpha: 0.2)
                : AppColors.approvedContainerColor;
        textColor = AppColors.approvedTextColor;
        break;
      case 'rejected':
        containerColor =
            isDarkMode
                ? AppColors.rejectTextColor.withValues(alpha: 0.2)
                : AppColors.rejectContainerColor;
        textColor = AppColors.rejectTextColor;
        break;
      default:
        containerColor =
            isDarkMode
                ? AppColors.pendingTextColor.withValues(alpha: 0.2)
                : AppColors.pendingContainerColor;
        textColor = AppColors.pendingTextColor;
    }

    return AppCard(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        spacing: 12,
        children: [
          TextLeaveRequestCard(title: 'Apply Date : ', subTitle: applyDate),
          TextLeaveRequestCard(title: 'Leave Type : ', subTitle: leaveType),
          TextLeaveRequestCard(
            title: 'Leave Duration : ',
            subTitle: leaveDuration,
          ),
          TextLeaveRequestCard(title: 'Days : ', subTitle: days),

          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: containerColor,
              borderRadius: BorderRadius.circular(6),
            ),
            child: Text(
              status,
              style: AppTextStyles.body100.copyWith(color: textColor),
            ),
          ),
        ],
      ),
    );
  }
}
