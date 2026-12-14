import 'dart:convert';

UpdateProfileImageResponse updateProfileImageResponseFromJson(String str) =>
    UpdateProfileImageResponse.fromJson(json.decode(str));

class UpdateProfileImageResponse {
  bool? success;
  String? message;

  UpdateProfileImageResponse({this.success, this.message});

  factory UpdateProfileImageResponse.fromJson(Map<String, dynamic> json) =>
      UpdateProfileImageResponse(
        success: json["success"],
        message: json["message"],
      );
}
