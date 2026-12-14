import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

/// Professional monthly date picker dialog widget
class MonthlyDatePickerDialog extends StatefulWidget {
  final DateTime initialSelectedMonth;
  final Function(DateTime selectedMonth) onApply;
  final String Function(DateTime) formatMonthYear;

  const MonthlyDatePickerDialog({
    super.key,
    required this.initialSelectedMonth,
    required this.onApply,
    required this.formatMonthYear,
  });

  @override
  State<MonthlyDatePickerDialog> createState() =>
      _MonthlyDatePickerDialogState();
}

class _MonthlyDatePickerDialogState extends State<MonthlyDatePickerDialog> {
  late int _selectedYear;
  late int _selectedMonth;
  late ScrollController _yearScrollController;
  late ScrollController _monthScrollController;

  final List<String> _months = [
    'january'.tr(),
    'february'.tr(),
    'march'.tr(),
    'april'.tr(),
    'may'.tr(),
    'june'.tr(),
    'july'.tr(),
    'august'.tr(),
    'september'.tr(),
    'october'.tr(),
    'november'.tr(),
    'december'.tr(),
  ];

  @override
  void initState() {
    super.initState();
    _selectedYear = widget.initialSelectedMonth.year;
    _selectedMonth = widget.initialSelectedMonth.month;

    // Calculate initial scroll positions
    final yearIndex = _selectedYear - 2020;
    final monthIndex = _selectedMonth - 1;

    _yearScrollController = ScrollController(
      initialScrollOffset: yearIndex * 60.0,
    );
    _monthScrollController = ScrollController(
      initialScrollOffset: monthIndex * 60.0,
    );
  }

  @override
  void dispose() {
    _yearScrollController.dispose();
    _monthScrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return Dialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      elevation: 8,
      backgroundColor: isDarkMode ? theme.cardColor : Colors.white,
      child: Container(
        constraints: const BoxConstraints(maxWidth: 400),
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(20),
          color: isDarkMode ? theme.cardColor : Colors.white,
          gradient:
              isDarkMode
                  ? null
                  : LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [Colors.white, Colors.grey.shade50],
                  ),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Header
            _buildHeader(),
            const SizedBox(height: 20),

            // Selected Preview
            _buildSelectedPreview(),
            const SizedBox(height: 20),

            // Month and Year Selector
            _buildMonthYearSelector(),
            const SizedBox(height: 24),

            // Action Buttons
            _buildActionButtons(),
          ],
        ),
      ),
    );
  }

  /// Builds the dialog header
  Widget _buildHeader() {
    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: AppColors.containerColor.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(
            Icons.calendar_month,
            color: AppColors.containerColor,
            size: 24,
          ),
        ),
        const SizedBox(width: 12),
        Text(
          'Select Month & Year',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: Theme.of(context).textTheme.titleLarge?.color,
          ),
        ),
      ],
    );
  }

  /// Builds month and year selector
  Widget _buildMonthYearSelector() {
    return Container(
      height: 240,
      padding: const EdgeInsets.symmetric(vertical: 16),
      decoration: BoxDecoration(
        border: Border.all(
          color: AppColors.containerColor.withValues(alpha: 0.2),
          width: 1.5,
        ),
        borderRadius: BorderRadius.circular(16),
        color: Theme.of(context).cardColor,
      ),
      child: Row(
        children: [
          // Month Selector
          Expanded(
            flex: 2,
            child: Column(
              children: [
                Text(
                  'month'.tr(),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: Theme.of(context).textTheme.titleMedium?.color,
                  ),
                ),
                const SizedBox(height: 8),
                const Divider(height: 1),
                Expanded(
                  child: ListView.builder(
                    controller: _monthScrollController,
                    itemCount: _months.length,
                    itemBuilder: (context, index) {
                      final month = index + 1;
                      final isSelected = month == _selectedMonth;

                      return InkWell(
                        onTap: () {
                          setState(() {
                            _selectedMonth = month;
                          });
                        },
                        child: Container(
                          height: 60,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color:
                                isSelected
                                    ? AppColors.containerColor.withValues(
                                      alpha: 0.1,
                                    )
                                    : Colors.transparent,
                            border: Border(
                              left: BorderSide(
                                color:
                                    isSelected
                                        ? AppColors.containerColor
                                        : Colors.transparent,
                                width: 3,
                              ),
                            ),
                          ),
                          child: Text(
                            _months[index],
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight:
                                  isSelected
                                      ? FontWeight.bold
                                      : FontWeight.w500,
                              color:
                                  isSelected
                                      ? AppColors.containerColor
                                      : Theme.of(
                                        context,
                                      ).textTheme.bodyMedium?.color,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),

          // Divider
          Container(
            width: 1,
            color:
                Theme.of(context).brightness == Brightness.dark
                    ? Colors.grey.shade700
                    : Colors.grey[300],
          ),

          // Year Selector
          Expanded(
            child: Column(
              children: [
                Text(
                  'year'.tr(),
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: Theme.of(context).textTheme.titleMedium?.color,
                  ),
                ),
                const SizedBox(height: 8),
                const Divider(height: 1),
                Expanded(
                  child: ListView.builder(
                    controller: _yearScrollController,
                    itemCount: DateTime.now().year - 2019,
                    itemBuilder: (context, index) {
                      final year = 2020 + index;
                      final isSelected = year == _selectedYear;

                      return InkWell(
                        onTap: () {
                          setState(() {
                            _selectedYear = year;
                          });
                        },
                        child: Container(
                          height: 60,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color:
                                isSelected
                                    ? AppColors.containerColor.withValues(
                                      alpha: 0.1,
                                    )
                                    : Colors.transparent,
                            border: Border(
                              right: BorderSide(
                                color:
                                    isSelected
                                        ? AppColors.containerColor
                                        : Colors.transparent,
                                width: 3,
                              ),
                            ),
                          ),
                          child: Text(
                            year.toString(),
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight:
                                  isSelected
                                      ? FontWeight.bold
                                      : FontWeight.w500,
                              color:
                                  isSelected
                                      ? AppColors.containerColor
                                      : Theme.of(
                                        context,
                                      ).textTheme.bodyMedium?.color,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Builds selected preview card
  Widget _buildSelectedPreview() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.containerColor.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: AppColors.containerColor.withValues(alpha: 0.3),
          width: 1.5,
        ),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: AppColors.containerColor,
              borderRadius: BorderRadius.circular(8),
            ),
            child: const Icon(
              Icons.check_circle,
              color: Colors.white,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'selected_period'.tr(),
                  style: TextStyle(
                    fontSize: 12,
                    color: Theme.of(context).textTheme.bodySmall?.color,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  '${_months[_selectedMonth - 1]} $_selectedYear',
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: AppColors.containerColor,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Builds action buttons
  Widget _buildActionButtons() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.end,
      children: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          style: TextButton.styleFrom(
            foregroundColor: Theme.of(context).textTheme.bodyLarge?.color,
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(10),
            ),
          ),
          child: Text(
            'cancel'.tr(),
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
          ),
        ),
        const SizedBox(width: 12),
        ElevatedButton(
          onPressed: () {
            // Create DateTime with selected month and year
            final selectedDate = DateTime(_selectedYear, _selectedMonth, 1);
            widget.onApply(selectedDate);
            Navigator.pop(context);
          },
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.containerColor,
            foregroundColor: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 12),
            elevation: 2,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(10),
            ),
          ),
          child: Text(
            'apply'.tr(),
            style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold),
          ),
        ),
      ],
    );
  }
}
