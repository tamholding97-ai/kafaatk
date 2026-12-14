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

/// Builds the timestamp fields for an attendance punch.
///
/// WHO USES WHICH FIELDS, and why it matters:
///
///   * An ONLINE punch sends the timezone fields but NOT `utcDate`/`utcTime`.
///     With those absent the server uses its own clock, which is the only
///     timestamp a device cannot forge. Before that, changing a device clock
///     moved the recorded punch time, and on web it needed no tampering at
///     all - a browser has no NTP, so the trusted clock silently degraded to
///     the wall clock and the app posted it in good faith.
///
///   * An OFFLINE-QUEUED punch does send them, because the server was not
///     present when it happened. The server bounds what it will accept (see
///     config/attendance.php): generous backwards, tight forwards.
///
/// Note this deliberately does NOT use `TrustedTimeService.requiredTrustedNow`
/// for the offline path. Refusing to queue a punch when no anchor has been
/// established - a cold start with no network, or a first page load on web -
/// would mean an employee simply cannot record attendance. Recording an
/// unverified time that the server then bounds is the better failure mode than
/// recording nothing, so availability wins here and the server does the
/// checking.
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
