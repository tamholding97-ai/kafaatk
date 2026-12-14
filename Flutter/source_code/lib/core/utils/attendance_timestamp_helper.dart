import 'package:on_hrm/core/services/trusted_time_service.dart';
import 'package:intl/intl.dart';
import 'package:on_hrm/data/local/shared_pref.dart';

class AttendanceTimestampPayload {
  AttendanceTimestampPayload({
    required this.localDateTime,
    required this.utcDateTime,
    required this.utcDate,
    required this.utcTime,
    required this.timeZone,
    required this.timeZoneOffset,
    required this.timeZoneOffsetMinutes,
  });

  final DateTime localDateTime;
  final DateTime utcDateTime;
  final String utcDate;
  final String utcTime;
  final String timeZone;
  final String timeZoneOffset;
  final int timeZoneOffsetMinutes;
}

class AttendanceTimestampHelper {
  static Future<AttendanceTimestampPayload> generate({
    DateTime? dateTime,
  }) async {
    final DateTime localDateTime = dateTime ?? await TrustedTimeService().now;
    final DateTime utcDateTime = localDateTime.toUtc();

    final String? storedTimeZone = await SharedPref.getValue(
      SharedPref.keyUserTimeZone,
    );
    final int? storedOffsetMinutes = await SharedPref.getIntValue(
      SharedPref.keyUserTimeZoneOffsetMinutes,
    );

    final String effectiveTimeZone =
        (storedTimeZone?.isNotEmpty ?? false)
            ? storedTimeZone!
            : localDateTime.timeZoneName;
    final int effectiveOffsetMinutes =
        storedOffsetMinutes ?? localDateTime.timeZoneOffset.inMinutes;

    return AttendanceTimestampPayload(
      localDateTime: localDateTime,
      utcDateTime: utcDateTime,
      utcDate: DateFormat('yyyy-MM-dd').format(utcDateTime),
      utcTime: DateFormat('HH:mm:ss').format(utcDateTime),
      timeZone: effectiveTimeZone,
      timeZoneOffset: formatOffset(effectiveOffsetMinutes),
      timeZoneOffsetMinutes: effectiveOffsetMinutes,
    );
  }

  static String formatOffset(int offsetMinutes) {
    final String sign = offsetMinutes >= 0 ? '+' : '-';
    final int minutes = offsetMinutes.abs();
    final int hoursPart = minutes ~/ 60;
    final int minutesPart = minutes % 60;
    return '$sign${hoursPart.toString().padLeft(2, '0')}:${minutesPart.toString().padLeft(2, '0')}';
  }
}
