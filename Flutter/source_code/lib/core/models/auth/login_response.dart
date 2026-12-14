// To parse this JSON data, do
//
//     final loginResponse = loginResponseFromJson(jsonString);

import 'dart:convert';

LoginResponse loginResponseFromJson(String str) =>
    LoginResponse.fromJson(json.decode(str));

String loginResponseToJson(LoginResponse data) => json.encode(data.toJson());

class LoginResponse {
  bool? success;
  String? message;
  Data? data;

  LoginResponse({this.success, this.message, this.data});

  factory LoginResponse.fromJson(Map<String, dynamic> json) => LoginResponse(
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
  int? id;
  String? name;
  String? email;
  String? employeeId;
  String? avatar;
  String? department;
  String? designation;
  String? role;
  String? gender;
  String? status;
  String? jobType;
  String? lang;
  String? manager;
  String? token;
  bool? emailVerifiedAt;
  String? timeZone;

  Data({
    this.id,
    this.name,
    this.email,
    this.employeeId,
    this.avatar,
    this.department,
    this.designation,
    this.role,
    this.gender,
    this.status,
    this.jobType,
    this.lang,
    this.manager,
    this.token,
    this.emailVerifiedAt,
    this.timeZone,
  });

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    id: json["id"],
    name: json["name"],
    email: json["email"],
    employeeId: json["employee_id"],
    avatar: json["avatar"],
    department: json["department"],
    designation: json["designation"],
    role: json["role"],
    gender: json["gender"],
    status: json["status"],
    jobType: json["job_type"],
    lang: json["lang"],
    manager: json["manager"],
    token: json["token"],
    emailVerifiedAt: json["email_verified_at"],
    timeZone: json["time_zone"],
  );

  Map<String, dynamic> toJson() => {
    "id": id,
    "name": name,
    "email": email,
    "employee_id": employeeId,
    "avatar": avatar,
    "department": department,
    "designation": designation,
    "role": role,
    "gender": gender,
    "status": status,
    "job_type": jobType,
    "lang": lang,
    "manager": manager,
    "token": token,
    "email_verified_at": emailVerifiedAt,
    "time_zone": timeZone,
  };
}
