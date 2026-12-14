import 'dart:convert';

DesignationListModel designationListModelFromJson(String str) =>
    DesignationListModel.fromJson(json.decode(str));

class DesignationListModel {
  bool? success;
  String? message;
  List<Designation>? data;

  DesignationListModel({this.success, this.message, this.data});

  factory DesignationListModel.fromJson(Map<String, dynamic> json) =>
      DesignationListModel(
        success: json["success"],
        message: json["message"],
        data:
            json["data"] == null
                ? []
                : List<Designation>.from(
                  json["data"]!.map((x) => Designation.fromJson(x)),
                ),
      );
}

class Designation {
  int? id;
  String? title;

  Designation({this.id, this.title});

  factory Designation.fromJson(Map<String, dynamic> json) =>
      Designation(id: json["id"], title: json["title"]);
}
