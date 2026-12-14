import 'dart:convert';

BreakStartResponse breakStartResponseFromJson(String str) =>
    BreakStartResponse.fromJson(json.decode(str));

String breakStartResponseToJson(BreakStartResponse data) =>
    json.encode(data.toJson());

class BreakStartResponse {
  bool? success;
  String? message;
  BreakStartData? data;

  BreakStartResponse({this.success, this.message, this.data});

  factory BreakStartResponse.fromJson(Map<String, dynamic> json) =>
      BreakStartResponse(
        success: json["success"],
        message: json["message"],
        data:
            json["data"] == null ? null : BreakStartData.fromJson(json["data"]),
      );

  Map<String, dynamic> toJson() => {
    "success": success,
    "message": message,
    "data": data?.toJson(),
  };
}

class BreakStartData {
  String? startTime;
  String? status;
  String? message;

  BreakStartData({this.startTime, this.status, this.message});

  factory BreakStartData.fromJson(Map<String, dynamic> json) => BreakStartData(
    startTime: json["start_time"],
    status: json["status"],
    message: json["message"],
  );

  Map<String, dynamic> toJson() => {
    "start_time": startTime,
    "status": status,
    "message": message,
  };
}
