// To parse this JSON data, do
//
//     final systemConfigurationResponse = systemConfigurationResponseFromJson(jsonString);

import 'dart:convert';

SystemConfigurationResponse systemConfigurationResponseFromJson(String str) =>
    SystemConfigurationResponse.fromJson(json.decode(str));

String systemConfigurationResponseToJson(SystemConfigurationResponse data) =>
    json.encode(data.toJson());

class SystemConfigurationResponse {
  bool? success;
  String? message;
  Data? data;

  SystemConfigurationResponse({this.success, this.message, this.data});

  factory SystemConfigurationResponse.fromJson(Map<String, dynamic> json) =>
      SystemConfigurationResponse(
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
  String? date;
  GreetingMessage? greetingMessage;
  String? timeZone;

  Data({this.date, this.greetingMessage, this.timeZone});

  factory Data.fromJson(Map<String, dynamic> json) => Data(
    date: json["date"],
    greetingMessage:
        json["greeting_message"] == null
            ? null
            : GreetingMessage.fromJson(json["greeting_message"]),
    timeZone: json["time_zone"],
  );

  Map<String, dynamic> toJson() => {
    "date": date,
    "greeting_message": greetingMessage?.toJson(),
    "time_zone": timeZone,
  };
}

class GreetingMessage {
  String? timeOfDay;
  String? icon;
  String? greeting;

  GreetingMessage({this.timeOfDay, this.icon, this.greeting});

  factory GreetingMessage.fromJson(Map<String, dynamic> json) =>
      GreetingMessage(
        timeOfDay: json["time_of_day"],
        icon: json["icon"],
        greeting: json["greeting"],
      );

  Map<String, dynamic> toJson() => {
    "time_of_day": timeOfDay,
    "icon": icon,
    "greeting": greeting,
  };
}
