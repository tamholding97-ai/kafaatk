// To parse this JSON data, do
//
//     final monthlyReportResponse = monthlyReportResponseFromJson(jsonString);

import 'dart:convert';

MonthlyReportResponse monthlyReportResponseFromJson(String str) =>
    MonthlyReportResponse.fromJson(json.decode(str));

String monthlyReportResponseToJson(MonthlyReportResponse data) =>
    json.encode(data.toJson());

class MonthlyReportResponse {
  bool? success;
  String? message;
  Data? data;

  MonthlyReportResponse({this.success, this.message, this.data});

  factory MonthlyReportResponse.fromJson(Map<String, dynamic> json) =>
      MonthlyReportResponse(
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
  int? workingDays;
  int? onTime;
  int? late;
  int? leftTimely;
  int? leftEarly;
  int? leftLater;
  int? onLeave;
  int? absent;

  Data({
    this.workingDays,
    this.onTime,
    this.late,
    this.leftTimely,
    this.leftEarly,
    this.leftLater,
    this.onLeave,
    this.absent,
  });

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    workingDays: json["working_days"],
    onTime: json["on_time"],
    late: json["late"],
    leftTimely: json["left_timely"],
    leftEarly: json["left_early"],
    leftLater: json["left_later"],
    onLeave: json["on_leave"],
    absent: json["absent"],
  );

  Map<String, dynamic> toJson() => {
    "working_days": workingDays,
    "on_time": onTime,
    "late": late,
    "left_timely": leftTimely,
    "left_early": leftEarly,
    "left_later": leftLater,
    "on_leave": onLeave,
    "absent": absent,
  };
}
