import 'dart:convert';

CheckInRequest checkInRequestFromJson(String str) =>
    CheckInRequest.fromJson(json.decode(str));

String checkInRequestToJson(CheckInRequest data) => json.encode(data.toJson());

class CheckInRequest {
  String? latitude;
  String? longitude;
  String? reason;
  String? utcDate;
  String? utcTime;
  String? timeZone;
  String? timeZoneOffset;
  int? timeZoneOffsetMinutes;

  CheckInRequest({
    this.latitude,
    this.longitude,
    this.reason,
    this.utcDate,
    this.utcTime,
    this.timeZone,
    this.timeZoneOffset,
    this.timeZoneOffsetMinutes,
  });

  factory CheckInRequest.fromJson(Map<String, dynamic> json) => CheckInRequest(
    latitude: json["latitude"],
    longitude: json["longitude"],
    reason: json["reason"],
    utcDate: json["utc_date"],
    utcTime: json["utc_time"],
    timeZone: json["time_zone"],
    timeZoneOffset: json["time_zone_offset"],
    timeZoneOffsetMinutes: json["time_zone_offset_minutes"],
  );

  Map<String, dynamic> toJson() {
    final map = <String, dynamic>{
      "latitude": latitude,
      "longitude": longitude,
      "reason": reason,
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
