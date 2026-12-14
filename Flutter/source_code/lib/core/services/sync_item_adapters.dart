import 'dart:convert';
import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';
import 'package:on_hrm/core/models/offline/offline_break_record.dart';
import 'package:on_hrm/core/services/smart_sync_service.dart';
import 'package:on_hrm/core/utils/attendance_timestamp_helper.dart';
import 'package:intl/intl.dart';

/// Adapters to convert offline records to SyncItems for SmartSyncService
class SyncItemAdapters {
  /// Convert OfflineAttendanceRecord to SyncItem
  static SyncItem fromAttendanceRecord(OfflineAttendanceRecord record) {
    final type = record.action == OfflineAttendanceAction.checkIn
        ? 'attendance_check_in'
        : 'attendance_check_out';

    // Prepare data map
    final data = <String, dynamic>{
      'latitude': record.latitude.toString(),
      'longitude': record.longitude.toString(),
      'reason': record.reason ?? '',
      'selfiePath': record.selfiePath,
      'utcDate': record.utcDate ??
          DateFormat('yyyy-MM-dd')
              .format(record.utcTimestamp ?? record.createdAt.toUtc()),
      'utcTime': record.utcTime ??
          DateFormat('HH:mm:ss')
              .format(record.utcTimestamp ?? record.createdAt.toUtc()),
      'timeZone': record.timeZone,
      'timeZoneOffset': record.timeZoneOffset ??
          AttendanceTimestampHelper.formatOffset(
            record.timeZoneOffsetMinutes ??
                (record.utcTimestamp ?? record.createdAt)
                    .toLocal()
                    .timeZoneOffset
                    .inMinutes,
          ),
      'timeZoneOffsetMinutes': record.timeZoneOffsetMinutes ??
          (record.utcTimestamp ?? record.createdAt)
              .toLocal()
              .timeZoneOffset
              .inMinutes,
    };

    // Calculate approximate size in bytes
    final dataJson = jsonEncode(data);
    final sizeInBytes = dataJson.length + (record.selfiePath?.length ?? 0) * 1024;

    return SyncItem(
      id: record.id,
      type: type,
      priority: SyncPriority.high, // Attendance is high priority
      createdAt: record.createdAt,
      data: data,
      sizeInBytes: sizeInBytes,
    );
  }

  /// Convert OfflineBreakRecord to SyncItem
  static SyncItem fromBreakRecord(OfflineBreakRecord record) {
    final type = record.action == OfflineBreakAction.breakIn
        ? 'break_start'
        : 'break_end';

    // Prepare data map
    final data = <String, dynamic>{
      'remark': record.remark ?? '',
      'utcDate': record.utcDate ??
          DateFormat('yyyy-MM-dd')
              .format(record.utcTimestamp ?? record.createdAt.toUtc()),
      'utcTime': record.utcTime ??
          DateFormat('HH:mm:ss')
              .format(record.utcTimestamp ?? record.createdAt.toUtc()),
      'timeZone': record.timeZone,
      'timeZoneOffset': record.timeZoneOffset ??
          AttendanceTimestampHelper.formatOffset(
            record.timeZoneOffsetMinutes ??
                (record.utcTimestamp ?? record.createdAt)
                    .toLocal()
                    .timeZoneOffset
                    .inMinutes,
          ),
      'timeZoneOffsetMinutes': record.timeZoneOffsetMinutes ??
          (record.utcTimestamp ?? record.createdAt)
              .toLocal()
              .timeZoneOffset
              .inMinutes,
    };

    // Calculate approximate size in bytes
    final dataJson = jsonEncode(data);
    final sizeInBytes = dataJson.length;

    return SyncItem(
      id: record.id,
      type: type,
      priority: SyncPriority.medium, // Breaks are medium priority
      createdAt: record.createdAt,
      data: data,
      sizeInBytes: sizeInBytes,
    );
  }

  /// Convert a list of attendance records to SyncItems
  static List<SyncItem> fromAttendanceRecords(
    List<OfflineAttendanceRecord> records,
  ) {
    return records.map((record) => fromAttendanceRecord(record)).toList();
  }

  /// Convert a list of break records to SyncItems
  static List<SyncItem> fromBreakRecords(List<OfflineBreakRecord> records) {
    return records.map((record) => fromBreakRecord(record)).toList();
  }
}
