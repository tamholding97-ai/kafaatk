import 'dart:convert';

BreakStartRequest breakStartRequestFromJson(String str) =>
    BreakStartRequest.fromJson(json.decode(str));

String breakStartRequestToJson(BreakStartRequest data) =>
    json.encode(data.toJson());

class BreakStartRequest {
  String? remark;
  String? utcDate;
  String? utcTime;
  String? timeZone;
  String? timeZoneOffset;
  int? timeZoneOffsetMinutes;

  BreakStartRequest({
    this.remark,
    this.utcDate,
    this.utcTime,
    this.timeZone,
    this.timeZoneOffset,
    this.timeZoneOffsetMinutes,
  });

  factory BreakStartRequest.fromJson(Map<String, dynamic> json) =>
      BreakStartRequest(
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
