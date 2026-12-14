import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/models/leave/assign_leave_response.dart';
import 'package:on_hrm/core/providers/leave/leave_provider.dart';
import 'package:provider/provider.dart';

/// Dynamic Leave Request Type Radio Button Widget
///
/// Displays leave types from API and handles selection
class LeaveRequestRadioButton extends StatelessWidget {
  const LeaveRequestRadioButton({super.key});

  @override
  Widget build(BuildContext context) {
    return Consumer<LeaveProvider>(
      builder: (context, leaveProvider, child) {
        final leaveTypes = leaveProvider.leaveData ?? [];
        final selectedLeaveTypeId = leaveProvider.selectedLeaveTypeId;

        // Show loading state
        if (leaveProvider.isLoading) {
          return Column(
            spacing: 12,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text("leave_request_type".tr(), style: AppTextStyles.heading3),

              AppCard(
                radiuss: BorderRadius.circular(8),
                padding: const EdgeInsets.all(20),
                child: const Center(
                  child: CircularProgressIndicator(color: AppColors.blue),
                ),
              ),
            ],
          );
        }

        // Show empty state
        if (leaveTypes.isEmpty) {
          return Column(
            spacing: 12,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    "leave_request_type".tr(),
                    style: AppTextStyles.heading3,
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 2,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.red.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: Text(
                      'required'.tr(),
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: Colors.red,
                      ),
                    ),
                  ),
                ],
              ),
              AppCard(
                radiuss: BorderRadius.circular(8),
                padding: const EdgeInsets.all(20),
                child: Center(
                  child: Text(
                    'no_leave_types_available'.tr(),
                    style: AppTextStyles.body2.copyWith(color: AppColors.grey),
                  ),
                ),
              ),
            ],
          );
        }

        return Column(
          spacing: 12,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text("leave_request_type".tr(), style: AppTextStyles.heading3),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.red.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Text(
                    'required'.tr(),
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                      color: Colors.red,
                    ),
                  ),
                ),
              ],
            ),
            AppCard(
              radiuss: BorderRadius.circular(8),
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  ...leaveTypes.asMap().entries.map((entry) {
                    final index = entry.key;
                    final leaveType = entry.value;

                    return Column(
                      children: [
                        _leaveTypeOption(
                          context,
                          leaveType,
                          selectedLeaveTypeId,
                          leaveProvider,
                        ),
                        // Add spacing between items, but not after the last item
                        if (index < leaveTypes.length - 1)
                          const SizedBox(height: 22),
                      ],
                    );
                  }),
                ],
              ),
            ),
          ],
        );
      },
    );
  }

  /// Builds a single leave type option
  Widget _leaveTypeOption(
    BuildContext context,
    Datum leaveType,
    int? selectedLeaveTypeId,
    LeaveProvider leaveProvider,
  ) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final isSelected = selectedLeaveTypeId == leaveType.leaveTypeId;
    final leaveTypeName = leaveType.type ?? 'unknown'.tr();
    final remainingDays = leaveType.remainingDays ?? 0;
    final isPaid = leaveType.isPaid == 1;

    return GestureDetector(
      onTap: () {
        // Set selected leave type in provider
        leaveProvider.setSelectedLeaveType(
          leaveType.leaveTypeId!,
          leaveType.leaveAssignId!,
          leaveTypeName,
        );
      },
      child: Container(
        padding: EdgeInsets.only(
          right: 20,
          left: isSelected ? 10 : 0,
          top: isSelected ? 10 : 0,
          bottom: isSelected ? 10 : 0,
        ),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(8),
          color:
              isSelected
                  ? AppColors.blue.withValues(alpha: 0.05)
                  : Colors.transparent,
        ),
        child: Row(
          children: [
            // Radio button indicator
            Container(
              width: 20,
              height: 20,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(
                  color:
                      isSelected
                          ? AppColors.blue
                          : (isDarkMode
                              ? Colors.white.withValues(alpha: 0.3)
                              : AppColors.lightGrey),
                  width: 1,
                ),
                color:
                    isSelected
                        ? AppColors.blue
                        : (isDarkMode ? Colors.transparent : Colors.white),
              ),
              child:
                  isSelected
                      ? const Icon(Icons.check, size: 16, color: Colors.white)
                      : null,
            ),
            const SizedBox(width: 12),

            // Leave type details
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Text(
                        leaveTypeName,
                        style: AppTextStyles.body1.copyWith(
                          fontWeight:
                              isSelected ? FontWeight.w600 : FontWeight.normal,
                          color:
                              isSelected
                                  ? (isDarkMode
                                      ? Colors.white
                                      : AppColors.textPrimary)
                                  : (isDarkMode
                                      ? Colors.white
                                      : AppColors.lightBlack),
                        ),
                      ),
                      const SizedBox(width: 8),
                      // Paid/Unpaid badge
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color:
                              isPaid
                                  ? AppColors.blue.withValues(alpha: 0.1)
                                  : (isDarkMode
                                      ? Colors.white.withValues(alpha: 0.1)
                                      : AppColors.grey.withValues(alpha: 0.1)),
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          isPaid ? 'paid'.tr() : 'unpaid'.tr(),
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w500,
                            color:
                                isPaid
                                    ? AppColors.blue
                                    : (isDarkMode
                                        ? Colors.white.withValues(alpha: 0.8)
                                        : AppColors.grey),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Row(
                    children: [
                      Text(
                        "$remainingDays",
                        style: AppTextStyles.body2.copyWith(
                          fontSize: 12,
                          color:
                              remainingDays > 0
                                  ? (isDarkMode
                                      ? Colors.white.withValues(alpha: 0.7)
                                      : AppColors.grey)
                                  : AppColors.errorColor,
                        ),
                      ),
                      SizedBox(width: 5),
                      Text(
                        'days_remaining'.tr(),
                        style: AppTextStyles.body2.copyWith(
                          fontSize: 12,
                          color:
                              remainingDays > 0
                                  ? (isDarkMode
                                      ? Colors.white.withValues(alpha: 0.7)
                                      : AppColors.grey)
                                  : AppColors.errorColor,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
