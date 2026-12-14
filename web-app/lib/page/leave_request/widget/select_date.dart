import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/providers/leave/leave_provider.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';

class SelectDate extends StatelessWidget {
  const SelectDate({super.key});

  @override
  Widget build(BuildContext context) {
    final leaveProvider = Provider.of<LeaveProvider>(context);

    return Column(
      spacing: 12,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text("select_date".tr(), style: AppTextStyles.heading3),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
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
          padding: const EdgeInsets.all(20),
          radiuss: BorderRadius.circular(8),
          child: Row(
            children: [
              Expanded(
                child: _DatePickerField(
                  label: "from_date".tr(),
                  selectedDate: leaveProvider.leaveFrom,
                  onDateSelected: (date) {
                    leaveProvider.setLeaveFrom(date);
                    // If end date is not set, automatically set it to start date
                    if (leaveProvider.leaveTo == null) {
                      leaveProvider.setLeaveTo(date);
                    }
                  },
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: _DatePickerField(
                  label: "to_date".tr(),
                  selectedDate: leaveProvider.leaveTo,
                  onDateSelected: (date) => leaveProvider.setLeaveTo(date),
                ),
              ),
            ],
          ),
        ),

        // Smart behavior hint
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AppColors.blue.withValues(alpha: 0.05),
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: AppColors.blue.withValues(alpha: 0.2),
              width: 1,
            ),
          ),
          child: Row(
            children: [
              Icon(Icons.lightbulb_outline, size: 16, color: AppColors.blue),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'smart_feature_single_day_hint'.tr(),
                  style: AppTextStyles.caption.copyWith(
                    color: AppColors.blue,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _DatePickerField extends StatelessWidget {
  final String label;
  final String? selectedDate;
  final Function(DateTime) onDateSelected;

  const _DatePickerField({
    required this.label,
    required this.selectedDate,
    required this.onDateSelected,
  });

  Future<void> _selectDate(BuildContext context) async {
    // Determine initial date based on current selection
    DateTime initialDate = DateTime.now();
    if (selectedDate != null) {
      final parsedDate = DateTime.tryParse(selectedDate!);
      if (parsedDate != null) {
        initialDate = parsedDate;
      }
    }

    final picked = await showDatePicker(
      context: context,
      initialDate: initialDate,
      firstDate: DateTime.now().subtract(
        const Duration(days: 1),
      ), // Allow yesterday
      lastDate: DateTime.now().add(
        const Duration(days: 365),
      ), // Allow up to 1 year ahead
      helpText:
          label == "from_date".tr()
              ? 'select_leave_start_date'.tr()
              : 'select_leave_end_date'.tr(),
    );

    if (picked != null) {
      onDateSelected(picked);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      spacing: 8,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: AppTextStyles.body2),
        AppCard(
          radiuss: BorderRadius.circular(4),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
          child: InkWell(
            onTap: () => _selectDate(context),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Flexible(
                  child: Text(
                    selectedDate ?? "select".tr(),
                    style: AppTextStyles.caption,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                const SizedBox(width: 8),
                Image.asset(AppImages.calender, height: 16, width: 16),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
