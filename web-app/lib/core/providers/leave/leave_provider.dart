import 'package:flutter/material.dart';
import 'package:on_hrm/core/models/leave/assign_leave_response.dart';
import 'package:on_hrm/data/repositories/leave/assign_leave_repository.dart';
import 'package:on_hrm/data/repositories/leave/submit_leave_request_repository.dart';

class LeaveProvider extends ChangeNotifier {
  // State variables
  bool _isLoading = false;
  String? _errorMessage;
  List<Datum>? _leaveData;

  // Leave request form state
  int? _selectedLeaveTypeId;
  int? _selectedLeaveAssignId;
  String? _selectedLeaveTypeName;
  bool _isSubmitting = false;
  String? _submissionError;
  // Extended form fields
  String? _leaveFrom; // yyyy-MM-dd
  String? _leaveTo; // yyyy-MM-dd
  String? _reason;
  String? _attachmentPath;

  // Getters
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  List<Datum>? get leaveData => _leaveData;

  // Leave request form getters
  int? get selectedLeaveTypeId => _selectedLeaveTypeId;
  int? get selectedLeaveAssignId => _selectedLeaveAssignId;
  String? get selectedLeaveTypeName => _selectedLeaveTypeName;
  bool get isSubmitting => _isSubmitting;
  String? get submissionError => _submissionError;
  String? get leaveFrom => _leaveFrom;
  String? get leaveTo => _leaveTo;
  String? get reason => _reason;
  String? get attachmentPath => _attachmentPath;

  LeaveProvider() {
    // Fetch leave data when provider is initialized
    fetchAssignedLeaves();
  }

  /// Fetch assigned leave data from API
  Future<void> fetchAssignedLeaves() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final response = await AssignLeaveRepository.getAssignedLeaves();

      if (response.result == true && response.data != null) {
        _leaveData = response.data!.data;
        _errorMessage = null;
      } else {
        _errorMessage = response.message ?? 'Failed to load leave data';
        _leaveData = null;
      }
    } catch (e) {
      _errorMessage = 'An error occurred: ${e.toString()}';
      _leaveData = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh leave data
  Future<void> refreshLeaveData() async {
    await fetchAssignedLeaves();
  }

  /// Get total remaining days
  int get totalRemainingDays {
    if (_leaveData == null || _leaveData!.isEmpty) return 0;
    return _leaveData!.fold<int>(
      0,
      (sum, item) => sum + (item.remainingDays ?? 0),
    );
  }

  /// Get total assigned days
  int get totalAssignedDays {
    if (_leaveData == null || _leaveData!.isEmpty) return 0;
    return _leaveData!.fold<int>(
      0,
      (sum, item) => sum + (item.assignsDays ?? 0),
    );
  }

  /// Get total approved days (used leaves)
  int get totalApprovedDays {
    if (_leaveData == null || _leaveData!.isEmpty) return 0;
    return _leaveData!.fold<int>(
      0,
      (sum, item) => sum + (item.approvedDays ?? 0),
    );
  }

  /// Set selected leave type
  void setSelectedLeaveType(
    int leaveTypeId,
    int leaveAssignId,
    String leaveTypeName,
  ) {
    _selectedLeaveTypeId = leaveTypeId;
    _selectedLeaveAssignId = leaveAssignId;
    _selectedLeaveTypeName = leaveTypeName;
    _submissionError = null;
    notifyListeners();
  }

  /// Clear selected leave type
  void clearSelectedLeaveType() {
    _selectedLeaveTypeId = null;
    _selectedLeaveAssignId = null;
    _selectedLeaveTypeName = null;
    _submissionError = null;
    notifyListeners();
  }

  /// Get selected leave type data
  Datum? get selectedLeaveTypeData {
    if (_selectedLeaveTypeId == null || _leaveData == null) return null;
    try {
      return _leaveData!.firstWhere(
        (item) => item.leaveTypeId == _selectedLeaveTypeId,
      );
    } catch (e) {
      return null;
    }
  }

  /// Submit leave request
  Future<bool> submitLeaveRequest({
    required String startDate,
    required String endDate,
    int? substituteId,
    String? reason,
    String? attachmentPath,
  }) async {
    // Validate leave type selection
    if (_selectedLeaveAssignId == null) {
      _submissionError = 'Please select a leave type';
      notifyListeners();
      return false;
    }

    _isSubmitting = true;
    _submissionError = null;
    notifyListeners();

    try {
      final response = await SubmitLeaveRequestRepository.submitLeaveRequest(
        leaveAssignId: _selectedLeaveAssignId!,
        startDate: startDate,
        endDate: endDate,
        substituteId: substituteId,
        reason: reason,
        attachmentPath: attachmentPath,
      );

      if (response.result == true) {
        _submissionError = null;
        // Refresh leave data after successful submission
        await fetchAssignedLeaves();
        // Clear all form fields
        resetFormState();
        return true;
      } else {
        _submissionError = response.message ?? 'Failed to submit leave request';
        _isSubmitting = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _submissionError = 'An error occurred: ${e.toString()}';
      _isSubmitting = false;
      notifyListeners();
      return false;
    }
  }

  /// Setters for extended form fields
  void setLeaveFrom(DateTime date) {
    _leaveFrom = _formatDate(date);
    notifyListeners();
  }

  void setLeaveTo(DateTime date) {
    _leaveTo = _formatDate(date);
    notifyListeners();
  }

  void setReason(String value) {
    _reason = value.trim();
    notifyListeners();
  }

  void setAttachmentPath(String? path) {
    _attachmentPath = path;
    notifyListeners();
  }

  /// Basic validation for dates
  String? validateForm({required int? substituteId}) {
    if (_selectedLeaveTypeId == null) {
      return 'Please select a leave type';
    }
    if (_leaveFrom == null || _leaveTo == null) {
      return 'Please select both From and To dates';
    }
    return null;
  }

  /// Helper to format date as yyyy-MM-dd
  String _formatDate(DateTime date) {
    final y = date.year.toString().padLeft(4, '0');
    final m = date.month.toString().padLeft(2, '0');
    final d = date.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }

  /// Clear submission error
  void clearSubmissionError() {
    _submissionError = null;
    notifyListeners();
  }

  /// Reset form state
  void resetFormState() {
    _selectedLeaveTypeId = null;
    _selectedLeaveAssignId = null;
    _selectedLeaveTypeName = null;
    _submissionError = null;
    _isSubmitting = false;
    _leaveFrom = null;
    _leaveTo = null;
    _reason = null;
    _attachmentPath = null;
    notifyListeners();
  }

  @override
  void dispose() {
    // Clean up any resources if needed in the future
    super.dispose();
  }
}
