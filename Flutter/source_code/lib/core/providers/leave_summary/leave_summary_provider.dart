import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/leave_summary/leave_summary_response.dart';
import 'package:on_hrm/data/repositories/leave_summary/leave_summary_repository.dart';

class LeaveSummaryProvider extends ChangeNotifier {
  // Leave Summary Data
  LeaveSummaryResponse? leaveSummaryResponse;
  List<Item>? leaveItems;

  // Loading States
  bool isLoading = false;

  // Pagination
  int currentPage = 1;
  int totalPages = 1;
  bool hasMoreData = true;

  // Error Handling
  String? errorMessage;

  /// Fetch Leave History
  Future<void> fetchLeaveHistory({bool isRefresh = false}) async {
    if (isRefresh) {
      currentPage = 1;
      hasMoreData = true;
      leaveItems = [];
    }

    if (!hasMoreData && !isRefresh) return;

    isLoading = true;
    errorMessage = null;
    notifyListeners();

    try {
      final response = await LeaveSummaryRepository.getLeaveHistory(
        page: currentPage,
        perPage: 10,
      );

      if (response.result == true && response.data != null) {
        leaveSummaryResponse = response.data;

        if (isRefresh || currentPage == 1) {
          leaveItems = response.data?.data?.items ?? [];
        } else {
          leaveItems?.addAll(response.data?.data?.items ?? []);
        }

        // Update pagination info
        final paginate = response.data?.data?.paginate;
        if (paginate != null) {
          totalPages = paginate.totalPages ?? 1;
          hasMoreData = currentPage < totalPages;
        }

        currentPage++;
      } else {
        errorMessage = response.message ?? 'Failed to fetch leave history';
      }
    } catch (e) {
      errorMessage = 'An error occurred: ${e.toString()}';
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  /// Format date for display (DD-MM-YYYY)
  String formatApplyDate(DateTime? date) {
    if (date == null) return '';
    return '${date.day.toString().padLeft(2, '0')}-${date.month.toString().padLeft(2, '0')}-${date.year}';
  }

  /// Format date range for display (DD/MM/YYYY - DD/MM/YYYY)
  String formatLeaveDuration(DateTime? from, DateTime? to) {
    if (from == null && to == null) return '';
    if (from == null) return formatDate(to!);
    if (to == null) return formatDate(from);

    final fromStr = formatDate(from);
    final toStr = formatDate(to);

    return '$fromStr - $toStr';
  }

  /// Format date for display (DD/MM/YYYY)
  String formatDate(DateTime date) {
    return '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';
  }

  /// Load more leave items (for pagination)
  Future<void> loadMoreLeaveItems() async {
    if (!isLoading && hasMoreData) {
      await fetchLeaveHistory();
    }
  }

  /// Refresh data
  Future<void> refreshData() async {
    await fetchLeaveHistory(isRefresh: true);
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
