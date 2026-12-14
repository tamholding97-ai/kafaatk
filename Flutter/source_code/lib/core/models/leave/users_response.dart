// To parse this JSON data, do
//
//     final usersResponse = usersResponseFromJson(jsonString);

import 'dart:convert';

UsersResponse usersResponseFromJson(String str) =>
    UsersResponse.fromJson(json.decode(str));

/// Response model for users/employees list API
class UsersResponse {
  bool? success;
  String? message;
  List<UserData>? data;

  UsersResponse({this.success, this.message, this.data});

  factory UsersResponse.fromJson(Map<String, dynamic> json) => UsersResponse(
    success: json["success"],
    message: json["message"],
    data:
        json["data"] == null
            ? []
            : List<UserData>.from(
              json["data"]!.map((x) => UserData.fromJson(x)),
            ),
  );
}

/// Individual user/employee data model
class UserData {
  int? id;
  String? name;
  String? avatar;
  String? personalNotificationChannel;
  String? departmentNotificationChannel;
  String? designation;
  String? department;
  String? email;

  UserData({
    this.id,
    this.name,
    this.avatar,
    this.personalNotificationChannel,
    this.departmentNotificationChannel,
    this.designation,
    this.department,
    this.email,
  });

  factory UserData.fromJson(Map<String, dynamic> json) => UserData(
    id: json["id"],
    name: json["name"],
    avatar: json["avatar"],
    personalNotificationChannel: json["personal_notification_channel"],
    departmentNotificationChannel: json["department_notification_channel"],
    designation: json["designation"],
    department: json["department"],
    email: json["email"],
  );

  /// Get display name for dropdown
  String get displayName {
    if (designation != null && designation!.isNotEmpty) {
      return '$name - $designation';
    }
    return name ?? 'Unknown User';
  }

  /// Get avatar URL or placeholder
  String get avatarUrl {
    return avatar ?? '';
  }
}
