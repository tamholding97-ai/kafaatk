import 'dart:convert';

EmployeeDirectoryListModel employeeDirectoryListModelFromJson(String str) =>
    EmployeeDirectoryListModel.fromJson(json.decode(str));

class EmployeeDirectoryListModel {
  bool? success;
  String? message;
  Data? data;

  EmployeeDirectoryListModel({this.success, this.message, this.data});

  factory EmployeeDirectoryListModel.fromJson(Map<String, dynamic> json) =>
      EmployeeDirectoryListModel(
        success: json["success"],
        message: json["message"],
        data: json["data"] == null ? null : Data.fromJson(json["data"]),
      );
}

class Data {
  List<EmployeeDirectory>? items;
  Paginate? paginate;

  Data({this.items, this.paginate});

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    items:
        json["items"] == null
            ? []
            : List<EmployeeDirectory>.from(
              json["items"]!.map((x) => EmployeeDirectory.fromJson(x)),
            ),
    paginate:
        json["paginate"] == null ? null : Paginate.fromJson(json["paginate"]),
  );
}

class EmployeeDirectory {
  String? name;
  String? phone;
  String? avatar;
  String? email;
  String? designation;
  String? status;
  String? statusColor;
  String? statusTitle;
  int? statusOrder;
  String? timeZone;
  String? department;
  String? employeeId;
  int? serial;

  EmployeeDirectory({
    this.name,
    this.phone,
    this.avatar,
    this.email,
    this.designation,
    this.status,
    this.statusColor,
    this.statusTitle,
    this.statusOrder,
    this.timeZone,
    this.department,
    this.employeeId,
    this.serial,
  });

  factory EmployeeDirectory.fromJson(Map<String, dynamic> json) =>
      EmployeeDirectory(
        name: json["name"],
        phone: json["phone"],
        avatar: json["avatar"],
        email: json["email"],
        designation: json["designation"],
        status: json["status"],
        statusColor: json["status_color"],
        statusTitle: json["status_title"],
        statusOrder: json["status_order"],
        timeZone: json["time_zone"],
        department: json["department"],
        employeeId: json["employee_id"],
        serial: json["serial"],
      );
}

class Paginate {
  int? currentPage;
  int? lastPage;
  int? perPage;
  int? totalItems;
  int? totalPages;

  Paginate({
    this.currentPage,
    this.lastPage,
    this.perPage,
    this.totalItems,
    this.totalPages,
  });

  factory Paginate.fromJson(Map<String, dynamic> json) => Paginate(
    currentPage: json["current_page"],
    lastPage: json["last_page"],
    perPage: json["per_page"],
    totalItems: json["total_items"],
    totalPages: json["total_pages"],
  );
}
