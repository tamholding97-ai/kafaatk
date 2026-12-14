import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/attendance_report/attendance_report_model.dart';
import 'package:on_hrm/data/repositories/attendance_report/attendace_report_repository.dart';

class AttendanceReportProvider extends ChangeNotifier {
  AttendanceReportProvider() {
    // Initialize with default date range (last 30 days)
    _startDate = DateTime.now().subtract(const Duration(days: 30));
    _endDate = DateTime.now();
    _selectedMonth = DateTime.now();
  }

  // State variables
  AttendanceReportModel? _dailyReport;
  MonthlyAttendanceReportModel? _monthlyReport;
  Map<String, dynamic>? _attendanceSummary;

  bool _isLoading = false;
  bool _isRefreshing = false;
  String? _errorMessage;

  // Date range for reports
  DateTime _startDate = DateTime.now().subtract(const Duration(days: 30));
  DateTime _endDate = DateTime.now();
  DateTime _selectedMonth = DateTime.now();

  // Pagination
  int _currentPage = 1;
  final int _perPage = 15;
  bool _hasMoreData = true;

  // Getters
  AttendanceReportModel? get dailyReport => _dailyReport;
  MonthlyAttendanceReportModel? get monthlyReport => _monthlyReport;
  Map<String, dynamic>? get attendanceSummary => _attendanceSummary;

  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  String? get errorMessage => _errorMessage;

  DateTime get startDate => _startDate;
  DateTime get endDate => _endDate;
  DateTime get selectedMonth => _selectedMonth;

  int get currentPage => _currentPage;
  int get perPage => _perPage;
  bool get hasMoreData => _hasMoreData;

  List<AttendanceItem> get dailyAttendanceItems =>
      _dailyReport?.data.items ?? [];
  MonthlyAttendanceData? get monthlyAttendanceData => _monthlyReport?.data;

  /// Fetch daily attendance report
  Future<void> fetchDailyAttendanceReport({
    DateTime? startDate,
    DateTime? endDate,
    bool refresh = false,
  }) async {
    if (refresh) {
      _isRefreshing = true;
      _currentPage = 1;
      _hasMoreData = true;
    } else {
      _isLoading = true;
    }

    _errorMessage = null;
    notifyListeners();

    try {
      // Use provided dates or fallback to internal dates
      final start = startDate ?? _startDate;
      final end = endDate ?? _endDate;

      // Update internal dates if provided
      if (startDate != null) _startDate = startDate;
      if (endDate != null) _endDate = endDate;

      final response =
          await AttendanceReportRepository.getDailyAttendanceReport(
            startDate: _formatDate(start),
            endDate: _formatDate(end),
            page: _currentPage,
            perPage: _perPage,
          );

      if (response.result != true || response.data == null) {
        throw Exception(
          response.message ?? 'Failed to fetch daily attendance report',
        );
      }

      final report = response.data!;

      if (refresh || _currentPage == 1) {
        _dailyReport = report;
      } else {
        // Append new items for pagination
        final existingItems = _dailyReport?.data.items ?? [];
        final newItems = report.data.items;
        final updatedItems = [...existingItems, ...newItems];

        _dailyReport = AttendanceReportModel(
          success: report.success,
          message: report.message,
          data: AttendanceReportData(
            items: updatedItems,
            paginate: report.data.paginate,
          ),
        );
      }

      _hasMoreData = _currentPage < report.data.paginate.totalPages;
      _startDate = start;
      _endDate = end;
    } catch (e) {
      _errorMessage = e.toString();
      if (kDebugMode) {
        debugPrint('Error fetching daily attendance report: $e');
      }
    } finally {
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    }
  }

  /// Fetch monthly attendance report
  Future<void> fetchMonthlyAttendanceReport({
    required String month,
    required String year,
    bool refresh = false,
  }) async {
    if (refresh) {
      _isRefreshing = true;
      _currentPage = 1;
      _hasMoreData = true;
    } else {
      _isLoading = true;
    }

    _errorMessage = null;
    notifyListeners();

    try {
      final response =
          await AttendanceReportRepository.getMonthlyAttendanceReport(
            month: month,
            year: year,
          );

      if (response.result != true || response.data == null) {
        throw Exception(
          response.message ?? 'Failed to fetch monthly attendance report',
        );
      }

      final report = response.data!;

      _monthlyReport = report;
    } catch (e) {
      _errorMessage = e.toString();
      if (kDebugMode) {
        debugPrint('Error fetching monthly attendance report: $e');
      }
    } finally {
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    }
  }

  /// Load more data (pagination)
  Future<void> loadMoreData({bool isMonthly = false}) async {
    if (!_hasMoreData || _isLoading) return;

    _currentPage++;

    if (isMonthly) {
      final now = DateTime.now();
      await fetchMonthlyAttendanceReport(
        month: now.month.toString(),
        year: now.year.toString(),
      );
    } else {
      await fetchDailyAttendanceReport();
    }
  }

  /// Refresh data
  Future<void> refreshData({bool isMonthly = false}) async {
    if (isMonthly) {
      final now = DateTime.now();
      await fetchMonthlyAttendanceReport(
        month: now.month.toString(),
        year: now.year.toString(),
        refresh: true,
      );
    } else {
      await fetchDailyAttendanceReport(refresh: true);
    }
  }

  /// Update date range for daily report
  void updateDateRange({
    required DateTime startDate,
    required DateTime endDate,
  }) {
    _startDate = startDate;
    _endDate = endDate;
    notifyListeners();
  }

  /// Update selected month for monthly report
  void updateSelectedMonth(DateTime month) {
    _selectedMonth = month;
    notifyListeners();
  }

  /// Fetch data based on report type (daily or monthly)
  Future<void> fetchReportData({required bool isMonthly}) async {
    if (isMonthly) {
      await fetchMonthlyAttendanceReport(
        month: _selectedMonth.month.toString().padLeft(2, '0'),
        year: _selectedMonth.year.toString(),
      );
    } else {
      await fetchDailyAttendanceReport(
        startDate: _startDate,
        endDate: _endDate,
      );
    }
  }

  /// Apply daily date range filter and fetch data
  Future<void> applyDailyDateFilter({
    required DateTime startDate,
    required DateTime endDate,
  }) async {
    if (kDebugMode) {
      debugPrint('=== APPLYING DAILY DATE FILTER ===');
      debugPrint('New Start Date: ${formatDisplayDate(startDate)}');
      debugPrint('New End Date: ${formatDisplayDate(endDate)}');
    }

    _startDate = startDate;
    _endDate = endDate;

    await fetchDailyAttendanceReport(startDate: startDate, endDate: endDate);
  }

  /// Apply monthly date filter and fetch data
  Future<void> applyMonthlyDateFilter({required DateTime month}) async {
    if (kDebugMode) {
      debugPrint('=== APPLYING MONTHLY DATE FILTER ===');
      debugPrint(
        'New Month: ${month.month.toString().padLeft(2, '0')}-${month.year}',
      );
    }

    _selectedMonth = month;

    await fetchMonthlyAttendanceReport(
      month: month.month.toString().padLeft(2, '0'),
      year: month.year.toString(),
    );
  }

  /// Clear error message
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }

  /// Reset all data
  void reset() {
    _dailyReport = null;
    _monthlyReport = null;
    _attendanceSummary = null;
    _isLoading = false;
    _isRefreshing = false;
    _errorMessage = null;
    _currentPage = 1;
    _hasMoreData = true;
    notifyListeners();
  }

  /// Format date for API (YYYY-MM-DD)
  String _formatDate(DateTime date) {
    return '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';
  }

  /// Format date for display (DD/MM/YYYY)
  String formatDisplayDate(DateTime date) {
    return '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';
  }

  /// Format month and year for display (Month YYYY)
  String formatMonthYear(DateTime date) {
    const months = [
      'January',
      'February',
      'March',
      'April',
      'May',
      'June',
      'July',
      'August',
      'September',
      'October',
      'November',
      'December',
    ];
    return '${months[date.month - 1]} ${date.year}';
  }

  /// Get status color based on attendance status
  Color getStatusColor(AttendanceStatus status) {
    switch (status) {
      case AttendanceStatus.fullDay:
        return const Color(0xFF4CAF50); // Green
      case AttendanceStatus.partialDay:
        return const Color(0xFFFF9800); // Orange
      case AttendanceStatus.shortDay:
        return const Color(0xFFF44336); // Red
      case AttendanceStatus.absent:
        return const Color(0xFF9E9E9E); // Grey
      case AttendanceStatus.holiday:
        return const Color(0xFF2196F3); // Blue
    }
  }

  /// Get attendance statistics
  Map<String, int> getAttendanceStatistics({bool isMonthly = false}) {
    if (isMonthly) {
      final monthlyData = monthlyAttendanceData;
      if (monthlyData == null) return {};

      return {
        'workingDays': monthlyData.workingDays,
        'onTime': monthlyData.onTime,
        'late': monthlyData.late,
        'leftTimely': monthlyData.leftTimely,
        'leftEarly': monthlyData.leftEarly,
        'leftLater': monthlyData.leftLater,
        'onLeave': monthlyData.onLeave,
        'absent': monthlyData.absent,
      };
    } else {
      final items = dailyAttendanceItems;
      final report = _dailyReport;

      // Use total items from pagination for accurate total count
      final totalDays = report?.data.paginate.totalItems ?? items.length;

      int fullDays = 0;
      int partialDays = 0;
      int shortDays = 0;
      int absentDays = 0;
      int holidayDays = 0;

      // Count status distribution from loaded items
      for (final item in items) {
        switch (item.status) {
          case AttendanceStatus.fullDay:
            fullDays++;
            break;
          case AttendanceStatus.partialDay:
            partialDays++;
            break;
          case AttendanceStatus.shortDay:
            shortDays++;
            break;
          case AttendanceStatus.absent:
            absentDays++;
            break;
          case AttendanceStatus.holiday:
            holidayDays++;
            break;
        }
      }

      return {
        'fullDays': fullDays,
        'partialDays': partialDays,
        'shortDays': shortDays,
        'absentDays': absentDays,
        'holidayDays': holidayDays,
        'totalDays': totalDays, // Use pagination total
      };
    }
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
