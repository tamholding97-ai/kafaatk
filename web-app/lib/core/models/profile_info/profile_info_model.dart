import 'dart:convert';

ProfileInfoModel profileInfoModelFromJson(String str) =>
    ProfileInfoModel.fromJson(json.decode(str));

class ProfileInfoModel {
  bool? success;
  String? message;
  Data? data;

  ProfileInfoModel({this.success, this.message, this.data});

  factory ProfileInfoModel.fromJson(Map<String, dynamic> json) =>
      ProfileInfoModel(
        success: json["success"],
        message: json["message"],
        data: json["data"] == null ? null : Data.fromJson(json["data"]),
      );
}

class Data {
  ProfileInfo? profileInfo;
  int? awardCount;
  List<Award>? awards;

  Data({this.profileInfo, this.awardCount, this.awards});

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    profileInfo:
        json["profile_info"] == null
            ? null
            : ProfileInfo.fromJson(json["profile_info"]),
    awardCount: json["award_count"],
    awards:
        json["awards"] == null
            ? []
            : List<Award>.from(json["awards"]!.map((x) => Award.fromJson(x))),
  );
}

class Award {
  int? id;
  String? awardType;
  DateTime? date;
  String? description;
  String? status;
  String? badge;

  Award({
    this.id,
    this.awardType,
    this.date,
    this.description,
    this.status,
    this.badge,
  });

  factory Award.fromJson(Map<String, dynamic> json) => Award(
    id: json["id"],
    awardType: json["award_type"],
    date: json["date"] == null ? null : DateTime.parse(json["date"]),
    description: json["description"],
    status: json["status"],
    badge: json["badge"],
  );
}

class ProfileInfo {
  int? id;
  String? name;
  String? email;
  String? phone;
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
  String? timeZone;
  DateTime? joiningDate;
  String? payrollType;
  String? bloodGroup;
  String? address;
  String? dutySchedule;
  String? country;
  String? religion;
  String? maritalStatus;
  String? dateOfBirth;
  int? profilePercentage;

  ProfileInfo({
    this.id,
    this.name,
    this.email,
    this.phone,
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
    this.timeZone,
    this.joiningDate,
    this.payrollType,
    this.bloodGroup,
    this.address,
    this.dutySchedule,
    this.country,
    this.religion,
    this.maritalStatus,
    this.dateOfBirth,
    this.profilePercentage,
  });

  factory ProfileInfo.fromJson(Map<String, dynamic> json) => ProfileInfo(
    id: json["id"],
    name: json["name"],
    email: json["email"],
    phone: json["phone"],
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
    timeZone: json["time_zone"],
    joiningDate:
        json["joining_date"] == null
            ? null
            : DateTime.parse(json["joining_date"]),
    payrollType: json["payroll_type"],
    bloodGroup: json["blood_group"],
    address: json["address"],
    dutySchedule: json["duty_schedule"],
    country: json["country"],
    religion: json["religion"],
    maritalStatus: json["marital_status"],
    dateOfBirth: json["date_of_birth"],
    profilePercentage: json["profile_percentage"],
  );
}
