import 'dart:convert';

CheckOutRequest checkOutRequestFromJson(String str) =>
    CheckOutRequest.fromJson(json.decode(str));

String checkOutRequestToJson(CheckOutRequest data) =>
    json.encode(data.toJson());

class CheckOutRequest {
  String? latitude;
  String? longitude;
  String? reason;
  String? utcDate;
  String? utcTime;
  String? timeZone;
  String? timeZoneOffset;
  int? timeZoneOffsetMinutes;
  bool? isAutoCheckout;

  CheckOutRequest({
    this.latitude,
    this.longitude,
    this.reason,
    this.utcDate,
    this.utcTime,
    this.timeZone,
    this.timeZoneOffset,
    this.timeZoneOffsetMinutes,
    this.isAutoCheckout,
  });

  factory CheckOutRequest.fromJson(Map<String, dynamic> json) =>
      CheckOutRequest(
        latitude: json["latitude"],
        longitude: json["longitude"],
        reason: json["reason"],
        utcDate: json["utc_date"],
        utcTime: json["utc_time"],
        timeZone: json["time_zone"],
        timeZoneOffset: json["time_zone_offset"],
        timeZoneOffsetMinutes: json["time_zone_offset_minutes"],
        isAutoCheckout: json["is_auto_checkout"],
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
      "is_auto_checkout": isAutoCheckout,
    };
    map.removeWhere((key, value) => value == null);
    return map;
  }
}
