import 'dart:convert';

CheckOutResponse checkOutResponseFromJson(String str) =>
    CheckOutResponse.fromJson(json.decode(str));

String checkOutResponseToJson(CheckOutResponse data) =>
    json.encode(data.toJson());

class CheckOutResponse {
  bool? success;
  String? message;
  CheckOutData? data;

  CheckOutResponse({this.success, this.message, this.data});

  factory CheckOutResponse.fromJson(Map<String, dynamic> json) =>
      CheckOutResponse(
        success: json["success"],
        message: json["message"],
        data: json["data"] == null ? null : CheckOutData.fromJson(json["data"]),
      );

  Map<String, dynamic> toJson() => {
    "success": success,
    "message": message,
    "data": data?.toJson(),
  };
}

class CheckOutData {
  String? checkOutTime;
  String? status;
  String? message;

  CheckOutData({this.checkOutTime, this.status, this.message});

  factory CheckOutData.fromJson(Map<String, dynamic> json) => CheckOutData(
    checkOutTime: json["check_out_time"],
    status: json["status"],
    message: json["message"],
  );

  Map<String, dynamic> toJson() => {
    "check_out_time": checkOutTime,
    "status": status,
    "message": message,
  };
}
