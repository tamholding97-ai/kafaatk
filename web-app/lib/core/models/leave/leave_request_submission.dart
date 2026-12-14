import 'dart:convert';

/// Request model for submitting a leave request
class LeaveRequestSubmission {
  final int leaveAssignId;
  final String startDate;
  final String endDate;
  final int? substituteId;
  final String? reason;
  final String? attachmentPath;

  LeaveRequestSubmission({
    required this.leaveAssignId,
    required this.startDate,
    required this.endDate,
    this.substituteId,
    this.reason,
    this.attachmentPath,
  });

  Map<String, dynamic> toJson() => {
    "leave_assign_id": leaveAssignId,
    "start_date": startDate,
    "end_date": endDate,
    if (substituteId != null) "substitute_id": substituteId,
    if (reason != null && reason!.isNotEmpty) "reason": reason,
    if (attachmentPath != null && attachmentPath!.isNotEmpty)
      "attachment": attachmentPath,
  };

  String toJsonString() => json.encode(toJson());

  @override
  String toString() => toJsonString();
}

/// Response model for leave request submission
LeaveRequestSubmissionResponse leaveRequestSubmissionResponseFromJson(
  String str,
) => LeaveRequestSubmissionResponse.fromJson(json.decode(str));

class LeaveRequestSubmissionResponse {
  final bool? success;
  final String? message;
  final LeaveRequestData? data;

  LeaveRequestSubmissionResponse({this.success, this.message, this.data});

  factory LeaveRequestSubmissionResponse.fromJson(
    Map<String, dynamic> json,
  ) => LeaveRequestSubmissionResponse(
    success: json["success"],
    message: json["message"],
    data: json["data"] == null ? null : LeaveRequestData.fromJson(json["data"]),
  );
}

class LeaveRequestData {
  final int? id;
  final int? employeeId;
  final int? leaveTypeId;
  final String? startDate;
  final String? endDate;
  final String? reason;
  final String? status;
  final int? substituteId;
  final String? attachmentPath;
  final String? createdAt;
  final String? updatedAt;

  LeaveRequestData({
    this.id,
    this.employeeId,
    this.leaveTypeId,
    this.startDate,
    this.endDate,
    this.reason,
    this.status,
    this.substituteId,
    this.attachmentPath,
    this.createdAt,
    this.updatedAt,
  });

  factory LeaveRequestData.fromJson(Map<String, dynamic> json) =>
      LeaveRequestData(
        id: json["id"],
        employeeId: json["employee_id"],
        leaveTypeId: json["leave_type_id"],
        startDate: json["start_date"],
        endDate: json["end_date"],
        reason: json["reason"],
        status: json["status"],
        substituteId: json["substitute_id"],
        attachmentPath: json["attachment_path"],
        createdAt: json["created_at"],
        updatedAt: json["updated_at"],
      );
}
