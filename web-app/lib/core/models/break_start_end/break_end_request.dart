import 'dart:convert';

BreakEndRequest breakEndRequestFromJson(String str) =>
    BreakEndRequest.fromJson(json.decode(str));

String breakEndRequestToJson(BreakEndRequest data) =>
    json.encode(data.toJson());

class BreakEndRequest {
  String? remark;
  String? utcDate;
  String? utcTime;
  String? timeZone;
  String? timeZoneOffset;
  int? timeZoneOffsetMinutes;

  BreakEndRequest({
    this.remark,
    this.utcDate,
    this.utcTime,
    this.timeZone,
    this.timeZoneOffset,
    this.timeZoneOffsetMinutes,
  });

  factory BreakEndRequest.fromJson(Map<String, dynamic> json) =>
      BreakEndRequest(
        remark: json["remark"],
        utcDate: json["utc_date"],
        utcTime: json["utc_time"],
        timeZone: json["time_zone"],
        timeZoneOffset: json["time_zone_offset"],
        timeZoneOffsetMinutes: json["time_zone_offset_minutes"],
      );

  Map<String, dynamic> toJson() {
    final map = <String, dynamic>{
      "remark": remark,
      "utc_date": utcDate,
      "utc_time": utcTime,
      "time_zone": timeZone,
      "time_zone_offset": timeZoneOffset,
      "time_zone_offset_minutes": timeZoneOffsetMinutes,
    };
    map.removeWhere((key, value) => value == null);
    return map;
  }
}
