import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/employee_directory/employee_directory_list_model.dart';
import 'package:on_hrm/core/models/employee_directory/designation_list_model.dart';
import 'package:on_hrm/data/repositories/employee_directory/employee_directory_repository.dart';

class EmployeeDirectoryProvider extends ChangeNotifier {
  // Employee Directory Data
  EmployeeDirectoryListModel? employeeDirectoryListModel;
  List<EmployeeDirectory>? employeeList;

  // Designation Data
  DesignationListModel? designationListModel;
  List<Designation>? designationList;

  // Loading States
  bool isLoading = false;
  bool isDesignationLoading = false;
  bool _isFirstLoad = true;
  bool _hasLoadedOnce = false;

  // Search and Filter
  String searchQuery = '';
  int? selectedDesignationId;
  String selectedDepartment = '';
  String selectedStatus = '';

  // Pagination
  int currentPage = 1;
  int totalPages = 1;
  bool hasMoreData = true;

  // Error Handling
  String? errorMessage;
  String? designationErrorMessage;

  /// Fetch Employee Directory List
  Future<void> fetchEmployeeDirectory({bool isRefresh = false}) async {
    if (isRefresh) {
      currentPage = 1;
      hasMoreData = true;
      employeeList = [];
    }

    if (!hasMoreData && !isRefresh) return;

    isLoading = true;
    errorMessage = null;
    notifyListeners();

    try {
      final response = await EmployeeDirectoryRepository.getEmployeeDirectory(
        page: currentPage,
        search: searchQuery.isNotEmpty ? searchQuery : null,
        designationId: selectedDesignationId,
        department: selectedDepartment.isNotEmpty ? selectedDepartment : null,
        status: selectedStatus.isNotEmpty ? selectedStatus : null,
      );

      if (response.result == true && response.data != null) {
        employeeDirectoryListModel = response.data;

        if (isRefresh || currentPage == 1) {
          employeeList = response.data?.data?.items ?? [];
        } else {
          employeeList?.addAll(response.data?.data?.items ?? []);
        }

        // Update pagination info
        final paginate = response.data?.data?.paginate;
        if (paginate != null) {
          totalPages = paginate.totalPages ?? 1;
          hasMoreData = currentPage < totalPages;
        }

        currentPage++;
        _hasLoadedOnce =
            true; // Mark that we've successfully loaded data at least once
      } else {
        errorMessage = response.message ?? 'Failed to fetch employee directory';
        _hasLoadedOnce =
            true; // Mark as loaded even on error to prevent infinite shimmer
      }
    } catch (e) {
      errorMessage = 'An error occurred: ${e.toString()}';
      _hasLoadedOnce =
          true; // Mark as loaded even on error to prevent infinite shimmer
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  /// Fetch Designation List
  Future<void> fetchDesignationList() async {
    isDesignationLoading = true;
    designationErrorMessage = null;
    notifyListeners();

    try {
      final response = await EmployeeDirectoryRepository.getDesignationList();

      if (response.result == true && response.data != null) {
        designationListModel = response.data;
        designationList = response.data?.data ?? [];
      } else {
        designationErrorMessage =
            response.message ?? 'Failed to fetch designation list';
      }
    } catch (e) {
      designationErrorMessage = 'An error occurred: ${e.toString()}';
    } finally {
      isDesignationLoading = false;
      notifyListeners();
    }
  }

  /// Search Employees
  void searchEmployees(String query) {
    searchQuery = query;
    fetchEmployeeDirectory(isRefresh: true);
  }

  /// Filter by Designation
  void filterByDesignationId(int? id) {
    selectedDesignationId = id;
    fetchEmployeeDirectory(isRefresh: true);
  }

  /// Filter by Department
  void filterByDepartment(String department) {
    selectedDepartment = department;
    fetchEmployeeDirectory(isRefresh: true);
  }

  /// Filter by Status
  void filterByStatus(String status) {
    selectedStatus = status;
    fetchEmployeeDirectory(isRefresh: true);
  }

  /// Clear all filters
  Future<void> clearFilters() async {
    searchQuery = '';
    selectedDesignationId = null;
    selectedDepartment = '';
    selectedStatus = '';
    await refreshData(); // Reload both employee directory and designation list
  }

  /// Load more employees (for pagination)
  Future<void> loadMoreEmployees() async {
    if (!isLoading && hasMoreData) {
      await fetchEmployeeDirectory();
    }
  }

  /// Refresh data
  Future<void> refreshData() async {
    final isFirstLoad = _isFirstLoad;
    final startTime = DateTime.now();

    // On first load, both methods will handle minimum delay
    // On subsequent refreshes, no minimum delay is applied
    await Future.wait([
      fetchEmployeeDirectory(isRefresh: true),
      fetchDesignationList(),
    ]);

    // Mark first load as complete after both requests finish
    // Ensure minimum loading time for first load to show shimmer
    if (isFirstLoad) {
      final elapsed = DateTime.now().difference(startTime);
      const minimumLoadTime = Duration(milliseconds: 800);
      if (elapsed < minimumLoadTime) {
        await Future.delayed(minimumLoadTime - elapsed);
      }
      _isFirstLoad = false;
      notifyListeners(); // Notify after delay to ensure shimmer shows
    }
  }

  /// Check if we should show shimmer (loading or first load without data)
  bool get shouldShowShimmer {
    return isLoading || (!_hasLoadedOnce && _isFirstLoad);
  }

  /// Get unique departments from employee list
  List<String?> getUniqueDepartments() {
    if (employeeList == null) return [];

    final departments =
        employeeList!
            .map((employee) => employee.department)
            .where((dept) => dept != null && dept.isNotEmpty)
            .toSet()
            .toList();

    departments.sort();
    return departments;
  }

  /// Get unique statuses from employee list
  List<String?> getUniqueStatuses() {
    if (employeeList == null) return [];

    final statuses =
        employeeList!
            .map((employee) => employee.statusTitle)
            .where((status) => status != null && status.isNotEmpty)
            .toSet()
            .toList();

    statuses.sort();
    return statuses;
  }

  /// Check if any filter is active
  bool get hasActiveFilters {
    return searchQuery.isNotEmpty ||
        selectedDesignationId != null ||
        selectedDepartment.isNotEmpty ||
        selectedStatus.isNotEmpty;
  }

  /// Get filtered employee count
  int get filteredEmployeeCount {
    return employeeList?.length ?? 0;
  }

  /// Get total employee count from pagination
  int get totalEmployeeCount {
    return employeeDirectoryListModel?.data?.paginate?.totalItems ?? 0;
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
