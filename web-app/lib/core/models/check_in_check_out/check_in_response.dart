import 'dart:convert';

CheckInResponse checkInResponseFromJson(String str) =>
    CheckInResponse.fromJson(json.decode(str));

String checkInResponseToJson(CheckInResponse data) =>
    json.encode(data.toJson());

class CheckInResponse {
  bool? success;
  String? message;
  CheckInData? data;

  CheckInResponse({this.success, this.message, this.data});

  factory CheckInResponse.fromJson(Map<String, dynamic> json) =>
      CheckInResponse(
        success: json["success"],
        message: json["message"],
        data: json["data"] == null ? null : CheckInData.fromJson(json["data"]),
      );

  Map<String, dynamic> toJson() => {
    "success": success,
    "message": message,
    "data": data?.toJson(),
  };
}

class CheckInData {
  String? checkInTime;
  String? status;
  String? message;

  CheckInData({this.checkInTime, this.status, this.message});

  factory CheckInData.fromJson(Map<String, dynamic> json) => CheckInData(
    checkInTime: json["check_in_time"],
    status: json["status"],
    message: json["message"],
  );

  Map<String, dynamic> toJson() => {
    "check_in_time": checkInTime,
    "status": status,
    "message": message,
  };
}
