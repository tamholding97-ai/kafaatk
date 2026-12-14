import 'dart:convert';

enum OfflineAttendanceAction { checkIn, checkOut }

extension OfflineAttendanceActionX on OfflineAttendanceAction {
  String get value {
    switch (this) {
      case OfflineAttendanceAction.checkIn:
        return 'check_in';
      case OfflineAttendanceAction.checkOut:
        return 'check_out';
    }
  }

  static OfflineAttendanceAction fromValue(String value) {
    switch (value) {
      case 'check_in':
        return OfflineAttendanceAction.checkIn;
      case 'check_out':
        return OfflineAttendanceAction.checkOut;
      default:
        throw ArgumentError('Unknown OfflineAttendanceAction "$value"');
    }
  }
}

class OfflineAttendanceRecord {
  const OfflineAttendanceRecord({
    required this.id,
    required this.action,
    required this.createdAt,
    required this.latitude,
    required this.longitude,
    this.reason,
    this.selfiePath,
    this.isSynced = false,
    this.syncedAt,
    this.failureReason,
    this.utcTimestamp,
    this.utcDate,
    this.utcTime,
    this.timeZone,
    this.timeZoneOffset,
    this.timeZoneOffsetMinutes,
    this.ownerTenant,
    this.ownerUserId,
  });

  final String id;
  final OfflineAttendanceAction action;
  final DateTime createdAt;
  final double latitude;
  final double longitude;
  final String? reason;
  final String? selfiePath;
  final bool isSynced;
  final DateTime? syncedAt;
  final String? failureReason;
  final DateTime? utcTimestamp;
  final String? utcDate;
  final String? utcTime;
  final String? timeZone;
  final String? timeZoneOffset;
  final int? timeZoneOffsetMinutes;

  /// Who queued this punch.
  ///
  /// The record used to carry NO identity at all - the server inferred the
  /// employee from whatever bearer token happened to be on disk at SYNC time,
  /// not at queue time. So an unsynced punch was flushed as whoever signed in
  /// next, complete with the original employee's GPS, selfie and timestamps.
  ///
  /// Filenames are now scoped by tenant+user, which alone prevents that. These
  /// fields are the second line of defence: a record whose owner does not match
  /// the current session is refused at sync time rather than being trusted
  /// because it was found in the "right" file.
  final String? ownerTenant;
  final int? ownerUserId;

  /// True when this record was queued by the session trying to sync it.
  ///
  /// Records predating owner tracking have a null owner. Those are treated as
  /// NOT belonging to anyone and are never synced - silently adopting them
  /// would recreate exactly the bug this guards against.
  bool isOwnedBy(String? tenant, int? userId) =>
      ownerTenant != null &&
      ownerUserId != null &&
      ownerTenant == tenant &&
      ownerUserId == userId;

  bool get isPending => !isSynced;

  OfflineAttendanceRecord copyWith({
    OfflineAttendanceAction? action,
    DateTime? createdAt,
    double? latitude,
    double? longitude,
    String? reason,
    String? selfiePath,
    bool? isSynced,
    DateTime? syncedAt,
    String? failureReason,
    bool clearSyncedAt = false,
    bool clearFailureReason = false,
    DateTime? utcTimestamp,
    String? utcDate,
    String? utcTime,
    String? timeZone,
    String? timeZoneOffset,
    int? timeZoneOffsetMinutes,
  }) {
    return OfflineAttendanceRecord(
      id: id,
      action: action ?? this.action,
      createdAt: createdAt ?? this.createdAt,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      reason: reason ?? this.reason,
      selfiePath: selfiePath ?? this.selfiePath,
      isSynced: isSynced ?? this.isSynced,
      syncedAt: clearSyncedAt ? null : (syncedAt ?? this.syncedAt),
      failureReason:
          clearFailureReason ? null : (failureReason ?? this.failureReason),
      utcTimestamp: utcTimestamp ?? this.utcTimestamp,
      utcDate: utcDate ?? this.utcDate,
      utcTime: utcTime ?? this.utcTime,
      timeZone: timeZone ?? this.timeZone,
      timeZoneOffset: timeZoneOffset ?? this.timeZoneOffset,
      timeZoneOffsetMinutes:
          timeZoneOffsetMinutes ?? this.timeZoneOffsetMinutes,
      // Ownership is immutable: it is set once at queue time and carried
      // through every update. Allowing it to be overwritten would let a
      // later session claim an earlier session's punch.
      ownerTenant: ownerTenant,
      ownerUserId: ownerUserId,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'action': action.value,
      'createdAt': createdAt.toIso8601String(),
      'latitude': latitude,
      'longitude': longitude,
      'reason': reason,
      'selfiePath': selfiePath,
      'isSynced': isSynced,
      'syncedAt': syncedAt?.toIso8601String(),
      'failureReason': failureReason,
      'utcTimestamp': utcTimestamp?.toIso8601String(),
      'utcDate': utcDate,
      'utcTime': utcTime,
      'timeZone': timeZone,
      'timeZoneOffset': timeZoneOffset,
      'ownerTenant': ownerTenant,
      'ownerUserId': ownerUserId,
      'timeZoneOffsetMinutes': timeZoneOffsetMinutes,
    };
  }

  factory OfflineAttendanceRecord.fromJson(Map<String, dynamic> json) {
    return OfflineAttendanceRecord(
      id: json['id'] as String,
      action: OfflineAttendanceActionX.fromValue(json['action'] as String),
      createdAt: DateTime.parse(json['createdAt'] as String),
      latitude: (json['latitude'] as num).toDouble(),
      longitude: (json['longitude'] as num).toDouble(),
      reason: json['reason'] as String?,
      selfiePath: json['selfiePath'] as String?,
      isSynced: json['isSynced'] as bool? ?? false,
      syncedAt:
          json['syncedAt'] != null
              ? DateTime.tryParse(json['syncedAt'] as String)
              : null,
      failureReason: json['failureReason'] as String?,
      utcTimestamp:
          json['utcTimestamp'] != null
              ? DateTime.tryParse(json['utcTimestamp'] as String)
              : null,
      utcDate: json['utcDate'] as String?,
      utcTime: json['utcTime'] as String?,
      timeZone: json['timeZone'] as String?,
      timeZoneOffset: json['timeZoneOffset'] as String?,
      timeZoneOffsetMinutes:
          json['timeZoneOffsetMinutes'] is int
              ? json['timeZoneOffsetMinutes'] as int
              : (json['timeZoneOffsetMinutes'] is String
                  ? int.tryParse(json['timeZoneOffsetMinutes'] as String)
                  : null),
      // Absent on records written before ownership tracking. Left null on
      // purpose: isOwnedBy() then reports false and the record is never
      // synced, which is the safe reading of "we do not know whose this is".
      ownerTenant: json['ownerTenant'] as String?,
      ownerUserId:
          json['ownerUserId'] is int
              ? json['ownerUserId'] as int
              : (json['ownerUserId'] is String
                  ? int.tryParse(json['ownerUserId'] as String)
                  : null),
    );
  }

  static List<OfflineAttendanceRecord> decodeList(String source) {
    final List<dynamic> data = jsonDecode(source) as List<dynamic>;
    return data
        .map(
          (e) => OfflineAttendanceRecord.fromJson(
            Map<String, dynamic>.from(e as Map),
          ),
        )
        .toList();
  }

  static String encodeList(List<OfflineAttendanceRecord> records) {
    final list = records.map((record) => record.toJson()).toList();
    return jsonEncode(list);
  }
}
