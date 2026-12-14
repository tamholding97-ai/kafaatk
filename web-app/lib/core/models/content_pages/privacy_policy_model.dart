import 'dart:convert';

PrivacyPolicyModel privacyPolicyModelFromJson(String str) =>
    PrivacyPolicyModel.fromJson(json.decode(str));

class PrivacyPolicyModel {
  bool? success;
  String? message;
  String? data;

  PrivacyPolicyModel({this.success, this.message, this.data});

  factory PrivacyPolicyModel.fromJson(Map<String, dynamic> json) =>
      PrivacyPolicyModel(
        success: json["success"],
        message: json["message"],
        data: json["data"],
      );
}
