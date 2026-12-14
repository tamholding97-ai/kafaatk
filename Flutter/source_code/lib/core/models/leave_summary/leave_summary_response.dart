// To parse this JSON data, do
//
//     final leaveSummaryResponse = leaveSummaryResponseFromJson(jsonString);

import 'dart:convert';

LeaveSummaryResponse leaveSummaryResponseFromJson(String str) =>
    LeaveSummaryResponse.fromJson(json.decode(str));

String leaveSummaryResponseToJson(LeaveSummaryResponse data) =>
    json.encode(data.toJson());

class LeaveSummaryResponse {
  bool? success;
  String? message;
  Data? data;

  LeaveSummaryResponse({this.success, this.message, this.data});

  factory LeaveSummaryResponse.fromJson(Map<String, dynamic> json) =>
      LeaveSummaryResponse(
        success: json["success"],
        message: json["message"],
        data: json["data"] == null ? null : Data.fromJson(json["data"]),
      );

  Map<String, dynamic> toJson() => {
    "success": success,
    "message": message,
    "data": data?.toJson(),
  };
}

class Data {
  List<Item>? items;
  Paginate? paginate;
  Status? status;
  List<LeaveSummary>? leaveSummary;

  Data({this.items, this.paginate, this.status, this.leaveSummary});

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    items:
        json["items"] == null
            ? []
            : List<Item>.from(json["items"]!.map((x) => Item.fromJson(x))),
    paginate:
        json["paginate"] == null ? null : Paginate.fromJson(json["paginate"]),
    status: json["status"] == null ? null : Status.fromJson(json["status"]),
    leaveSummary:
        json["leaveSummary"] == null
            ? []
            : List<LeaveSummary>.from(
              json["leaveSummary"]!.map((x) => LeaveSummary.fromJson(x)),
            ),
  );

  Map<String, dynamic> toJson() => {
    "items":
        items == null ? [] : List<dynamic>.from(items!.map((x) => x.toJson())),
    "paginate": paginate?.toJson(),
    "status": status?.toJson(),
    "leaveSummary":
        leaveSummary == null
            ? []
            : List<dynamic>.from(leaveSummary!.map((x) => x.toJson())),
  };
}

class Item {
  int? id;
  DateTime? applyDate;
  DateTime? leaveFrom;
  DateTime? leaveTo;
  int? days;
  String? reason;
  String? status;
  dynamic referredTo;
  String? type;

  Item({
    this.id,
    this.applyDate,
    this.leaveFrom,
    this.leaveTo,
    this.days,
    this.reason,
    this.status,
    this.referredTo,
    this.type,
  });

  factory Item.fromJson(Map<String, dynamic> json) => Item(
    id: json["id"],
    applyDate:
        json["apply_date"] == null ? null : DateTime.parse(json["apply_date"]),
    leaveFrom:
        json["leave_from"] == null ? null : DateTime.parse(json["leave_from"]),
    leaveTo: json["leave_to"] == null ? null : DateTime.parse(json["leave_to"]),
    days: json["days"],
    reason: json["reason"],
    status: json["status"],
    referredTo: json["referred_to"],
    type: json["type"],
  );

  Map<String, dynamic> toJson() => {
    "id": id,
    "apply_date":
        "${applyDate!.year.toString().padLeft(4, '0')}-${applyDate!.month.toString().padLeft(2, '0')}-${applyDate!.day.toString().padLeft(2, '0')}",
    "leave_from":
        "${leaveFrom!.year.toString().padLeft(4, '0')}-${leaveFrom!.month.toString().padLeft(2, '0')}-${leaveFrom!.day.toString().padLeft(2, '0')}",
    "leave_to":
        "${leaveTo!.year.toString().padLeft(4, '0')}-${leaveTo!.month.toString().padLeft(2, '0')}-${leaveTo!.day.toString().padLeft(2, '0')}",
    "days": days,
    "reason": reason,
    "status": status,
    "referred_to": referredTo,
    "type": type,
  };
}

class LeaveSummary {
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

  LeaveSummary({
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

  factory LeaveSummary.fromJson(Map<String, dynamic> json) => LeaveSummary(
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

  Map<String, dynamic> toJson() => {
    "leave_type_id": leaveTypeId,
    "leave_assign_id": leaveAssignId,
    "leave_request_id": leaveRequestId,
    "type": type,
    "is_paid": isPaid,
    "assigns_days": assignsDays,
    "approved_days": approvedDays,
    "remaining_days": remainingDays,
    "status": status,
    "role": role,
  };
}

class Paginate {
  int? currentPage;
  int? lastPage;
  int? perPage;
  int? totalItems;
  int? totalPages;

  Paginate({
    this.currentPage,
    this.lastPage,
    this.perPage,
    this.totalItems,
    this.totalPages,
  });

  factory Paginate.fromJson(Map<String, dynamic> json) => Paginate(
    currentPage: json["current_page"],
    lastPage: json["last_page"],
    perPage: json["per_page"],
    totalItems: json["total_items"],
    totalPages: json["total_pages"],
  );

  Map<String, dynamic> toJson() => {
    "current_page": currentPage,
    "last_page": lastPage,
    "per_page": perPage,
    "total_items": totalItems,
    "total_pages": totalPages,
  };
}

class Status {
  String? approved;
  String? pending;
  String? rejected;
  String? cancelled;
  String? referred;

  Status({
    this.approved,
    this.pending,
    this.rejected,
    this.cancelled,
    this.referred,
  });

  factory Status.fromJson(Map<String, dynamic> json) => Status(
    approved: json["approved"],
    pending: json["pending"],
    rejected: json["rejected"],
    cancelled: json["cancelled"],
    referred: json["referred"],
  );

  Map<String, dynamic> toJson() => {
    "approved": approved,
    "pending": pending,
    "rejected": rejected,
    "cancelled": cancelled,
    "referred": referred,
  };
}
