// To parse this JSON data, do
//
//     final logOutResponse = logOutResponseFromJson(jsonString);

import 'dart:convert';

LogOutResponse logOutResponseFromJson(String str) =>
    LogOutResponse.fromJson(json.decode(str));

String logOutResponseToJson(LogOutResponse data) => json.encode(data.toJson());

class LogOutResponse {
  bool? success;
  String? message;

  LogOutResponse({this.success, this.message});

  factory LogOutResponse.fromJson(Map<String, dynamic> json) =>
      LogOutResponse(success: json["success"], message: json["message"]);

  Map<String, dynamic> toJson() => {"success": success, "message": message};
}
