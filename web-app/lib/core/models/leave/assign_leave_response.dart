// To parse this JSON data, do
//
//     final assignLeaveResponse = assignLeaveResponseFromJson(jsonString);

import 'dart:convert';

AssignLeaveResponse assignLeaveResponseFromJson(String str) =>
    AssignLeaveResponse.fromJson(json.decode(str));

class AssignLeaveResponse {
  bool? success;
  String? message;
  List<Datum>? data;

  AssignLeaveResponse({this.success, this.message, this.data});

  factory AssignLeaveResponse.fromJson(Map<String, dynamic> json) =>
      AssignLeaveResponse(
        success: json["success"],
        message: json["message"],
        data:
            json["data"] == null
                ? []
                : List<Datum>.from(json["data"]!.map((x) => Datum.fromJson(x))),
      );
}

class Datum {
  int? leaveTypeId;
  int? leaveAssignId;
  int? leaveRequestId;
  String? type;
  int? isPaid;
  int? assignsDays;
  int? approvedDays;
  int? remainingDays;
  String? status;
  String? role;

  Datum({
    this.leaveTypeId,
    this.leaveAssignId,
    this.leaveRequestId,
    this.type,
    this.isPaid,
    this.assignsDays,
    this.approvedDays,
    this.remainingDays,
    this.status,
    this.role,
  });

  factory Datum.fromJson(Map<String, dynamic> json) => Datum(
    leaveTypeId: json["leave_type_id"],
    leaveAssignId: json["leave_assign_id"],
    leaveRequestId: json["leave_request_id"],
    type: json["type"],
    isPaid: json["is_paid"],
    assignsDays: json["assigns_days"],
    approvedDays: json["approved_days"],
    remainingDays: json["remaining_days"],
    status: json["status"],
    role: json["role"],
  );
}
