import 'package:easy_localization/easy_localization.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/constants/app_colors.dart';

/// Professional daily date range picker dialog widget
class DailyDatePickerDialog extends StatefulWidget {
  final DateTime initialStartDate;
  final DateTime initialEndDate;
  final Function(DateTime startDate, DateTime endDate) onApply;

  const DailyDatePickerDialog({
    super.key,
    required this.initialStartDate,
    required this.initialEndDate,
    required this.onApply,
  });

  @override
  State<DailyDatePickerDialog> createState() => _DailyDatePickerDialogState();
}

class _DailyDatePickerDialogState extends State<DailyDatePickerDialog> {
  late DateTime _tempStartDate;
  late DateTime _tempEndDate;

  @override
  void initState() {
    super.initState();
    _tempStartDate = widget.initialStartDate;
    _tempEndDate = widget.initialEndDate;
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
            const SizedBox(height: 24),

            // Start Date Selector
            _buildDateCard(
              label: 'start_date'.tr(),
              date: _tempStartDate,
              icon: Icons.event_available,
              onTap: () => _selectStartDate(),
            ),
            const SizedBox(height: 16),

            // End Date Selector
            _buildDateCard(
              label: 'end_date'.tr(),
              date: _tempEndDate,
              icon: Icons.event_busy,
              onTap: () => _selectEndDate(),
            ),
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
          child: const Icon(
            Icons.date_range,
            color: AppColors.containerColor,
            size: 24,
          ),
        ),
        const SizedBox(width: 12),
        Text(
          'select_date_range'.tr(),
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: Theme.of(context).textTheme.titleLarge?.color,
          ),
        ),
      ],
    );
  }

  /// Builds a professional date card
  Widget _buildDateCard({
    required String label,
    required DateTime date,
    required IconData icon,
    required VoidCallback onTap,
  }) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          border: Border.all(
            color: AppColors.containerColor.withValues(alpha: 0.3),
            width: 1.5,
          ),
          borderRadius: BorderRadius.circular(12),
          color: isDarkMode ? theme.cardColor : Colors.white,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: isDarkMode ? 0.3 : 0.1),
              spreadRadius: 1,
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: AppColors.containerColor.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(icon, color: AppColors.containerColor, size: 20),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: 12,
                      color: Theme.of(context).textTheme.bodySmall?.color,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _formatDate(date),
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: Theme.of(context).textTheme.bodyLarge?.color,
                    ),
                  ),
                ],
              ),
            ),
            Icon(
              Icons.arrow_forward_ios,
              size: 16,
              color: Theme.of(context).iconTheme.color?.withValues(alpha: 0.6),
            ),
          ],
        ),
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
            widget.onApply(_tempStartDate, _tempEndDate);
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
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
        ),
      ],
    );
  }

  /// Select start date
  Future<void> _selectStartDate() async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final date = await showDatePicker(
      context: context,
      initialDate: _tempStartDate,
      firstDate: DateTime(2020),
      lastDate: DateTime.now(),
      builder:
          (context, child) => Theme(
            data: theme.copyWith(
              colorScheme: ColorScheme(
                brightness: isDarkMode ? Brightness.dark : Brightness.light,
                primary: AppColors.containerColor,
                onPrimary: Colors.white,
                secondary: AppColors.containerColor,
                onSecondary: Colors.white,
                error: Colors.red,
                onError: Colors.white,
                surface: isDarkMode ? theme.cardColor : Colors.white,
                onSurface:
                    isDarkMode
                        ? theme.textTheme.bodyLarge?.color ?? Colors.white
                        : Colors.black,
              ),
            ),
            child: child!,
          ),
    );
    if (date != null) {
      setState(() {
        _tempStartDate = date;
        if (_tempStartDate.isAfter(_tempEndDate)) {
          _tempEndDate = _tempStartDate;
        }
      });
    }
  }

  /// Select end date
  Future<void> _selectEndDate() async {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    final date = await showDatePicker(
      context: context,
      initialDate: _tempEndDate,
      firstDate: _tempStartDate,
      lastDate: DateTime.now(),
      builder:
          (context, child) => Theme(
            data: theme.copyWith(
              colorScheme: ColorScheme(
                brightness: isDarkMode ? Brightness.dark : Brightness.light,
                primary: AppColors.containerColor,
                onPrimary: Colors.white,
                secondary: AppColors.containerColor,
                onSecondary: Colors.white,
                error: Colors.red,
                onError: Colors.white,
                surface: isDarkMode ? theme.cardColor : Colors.white,
                onSurface:
                    isDarkMode
                        ? theme.textTheme.bodyLarge?.color ?? Colors.white
                        : Colors.black,
              ),
            ),
            child: child!,
          ),
    );
    if (date != null) {
      setState(() {
        _tempEndDate = date;
      });
    }
  }

  /// Format date for display
  String _formatDate(DateTime date) {
    return '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';
  }
}
