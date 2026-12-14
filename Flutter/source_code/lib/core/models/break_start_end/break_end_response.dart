import 'dart:convert';

BreakEndResponse breakEndResponseFromJson(String str) =>
    BreakEndResponse.fromJson(json.decode(str));

String breakEndResponseToJson(BreakEndResponse data) =>
    json.encode(data.toJson());

class BreakEndResponse {
  bool? success;
  String? message;
  BreakEndData? data;

  BreakEndResponse({this.success, this.message, this.data});

  factory BreakEndResponse.fromJson(Map<String, dynamic> json) =>
      BreakEndResponse(
        success: json["success"],
        message: json["message"],
        data: json["data"] == null ? null : BreakEndData.fromJson(json["data"]),
      );

  Map<String, dynamic> toJson() => {
    "success": success,
    "message": message,
    "data": data?.toJson(),
  };
}

class BreakEndData {
  String? endTime;
  String? totalBreakTime;
  String? status;
  String? message;

  BreakEndData({this.endTime, this.totalBreakTime, this.status, this.message});

  factory BreakEndData.fromJson(Map<String, dynamic> json) => BreakEndData(
    endTime: json["end_time"],
    totalBreakTime: json["total_break_time"],
    status: json["status"],
    message: json["message"],
  );

  Map<String, dynamic> toJson() => {
    "end_time": endTime,
    "total_break_time": totalBreakTime,
    "status": status,
    "message": message,
  };
}
