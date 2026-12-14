import 'dart:convert';

ChangePasswordResponse changePasswordResponseFromJson(String str) =>
    ChangePasswordResponse.fromJson(json.decode(str));

class ChangePasswordResponse {
  bool? success;
  String? message;

  ChangePasswordResponse({this.success, this.message});

  factory ChangePasswordResponse.fromJson(Map<String, dynamic> json) =>
      ChangePasswordResponse(
        success: json["success"],
        message: json["message"],
      );
}

class ChangePasswordRequest {
  final String currentPassword;
  final String password;
  final String passwordConfirmation;

  ChangePasswordRequest({
    required this.currentPassword,
    required this.password,
    required this.passwordConfirmation,
  });

  Map<String, dynamic> toJson() => {
    "current_password": currentPassword,
    "password": password,
    "password_confirmation": passwordConfirmation,
  };
}
