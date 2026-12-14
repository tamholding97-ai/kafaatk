// To parse this JSON data, do
//
//     final attendanceReportResponse = attendanceReportResponseFromJson(jsonString);

import 'dart:convert';

AttendanceReportResponse attendanceReportResponseFromJson(String str) =>
    AttendanceReportResponse.fromJson(json.decode(str));

String attendanceReportResponseToJson(AttendanceReportResponse data) =>
    json.encode(data.toJson());

class AttendanceReportResponse {
  bool? success;
  String? message;
  Data? data;

  AttendanceReportResponse({this.success, this.message, this.data});

  factory AttendanceReportResponse.fromJson(Map<String, dynamic> json) =>
      AttendanceReportResponse(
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
  List<Item>? items;
  Paginate? paginate;

  Data({this.items, this.paginate});

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    items:
        json["items"] == null
            ? []
            : List<Item>.from(json["items"]!.map((x) => Item.fromJson(x))),
    paginate:
        json["paginate"] == null ? null : Paginate.fromJson(json["paginate"]),
  );

  Map<String, dynamic> toJson() => {
    "items":
        items == null ? [] : List<dynamic>.from(items!.map((x) => x.toJson())),
    "paginate": paginate?.toJson(),
  };
}

class Item {
  int? id;
  String? name;
  String? date;
  String? startTime;
  String? endTime;
  String? workedTime;

  Item({
    this.id,
    this.name,
    this.date,
    this.startTime,
    this.endTime,
    this.workedTime,
  });

  factory Item.fromJson(Map<String, dynamic> json) => Item(
    id: json["id"],
    name: json["name"],
    date: json["date"],
    startTime: json["start_time"],
    endTime: json["end_time"],
    workedTime: json["worked_time"],
  );

  Map<String, dynamic> toJson() => {
    "id": id,
    "name": name,
    "date": date,
    "start_time": startTime,
    "end_time": endTime,
    "worked_time": workedTime,
  };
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

  Map<String, dynamic> toJson() => {
    "current_page": currentPage,
    "last_page": lastPage,
    "per_page": perPage,
    "total_items": totalItems,
    "total_pages": totalPages,
  };
}
