import 'dart:convert';

enum OfflineBreakAction { breakIn, breakEnd }

extension OfflineBreakActionX on OfflineBreakAction {
  String get value {
    switch (this) {
      case OfflineBreakAction.breakIn:
        return 'break_in';
      case OfflineBreakAction.breakEnd:
        return 'break_end';
    }
  }

  static OfflineBreakAction fromValue(String value) {
    switch (value) {
      case 'break_in':
        return OfflineBreakAction.breakIn;
      case 'break_end':
        return OfflineBreakAction.breakEnd;
      default:
        throw ArgumentError('Unknown OfflineBreakAction "$value"');
    }
  }
}

class OfflineBreakRecord {
  const OfflineBreakRecord({
    required this.id,
    required this.action,
    required this.createdAt,
    this.remark,
    this.isSynced = false,
    this.syncedAt,
    this.failureReason,
    this.utcTimestamp,
    this.utcDate,
    this.utcTime,
    this.timeZone,
    this.timeZoneOffset,
    this.timeZoneOffsetMinutes,
  });

  final String id;
  final OfflineBreakAction action;
  final DateTime createdAt;
  final String? remark;
  final bool isSynced;
  final DateTime? syncedAt;
  final String? failureReason;
  final DateTime? utcTimestamp;
  final String? utcDate;
  final String? utcTime;
  final String? timeZone;
  final String? timeZoneOffset;
  final int? timeZoneOffsetMinutes;

  bool get isPending => !isSynced;

  OfflineBreakRecord copyWith({
    OfflineBreakAction? action,
    DateTime? createdAt,
    String? remark,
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
    return OfflineBreakRecord(
      id: id,
      action: action ?? this.action,
      createdAt: createdAt ?? this.createdAt,
      remark: remark ?? this.remark,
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
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'action': action.value,
      'createdAt': createdAt.toIso8601String(),
      'remark': remark,
      'isSynced': isSynced,
      'syncedAt': syncedAt?.toIso8601String(),
      'failureReason': failureReason,
      'utcTimestamp': utcTimestamp?.toIso8601String(),
      'utcDate': utcDate,
      'utcTime': utcTime,
      'timeZone': timeZone,
      'timeZoneOffset': timeZoneOffset,
      'timeZoneOffsetMinutes': timeZoneOffsetMinutes,
    };
  }

  factory OfflineBreakRecord.fromJson(Map<String, dynamic> json) {
    return OfflineBreakRecord(
      id: json['id'] as String,
      action: OfflineBreakActionX.fromValue(json['action'] as String),
      createdAt: DateTime.parse(json['createdAt'] as String),
      remark: json['remark'] as String?,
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
    );
  }

  static List<OfflineBreakRecord> decodeList(String source) {
    final List<dynamic> data = jsonDecode(source) as List<dynamic>;
    return data
        .map(
          (e) => OfflineBreakRecord.fromJson(
            Map<String, dynamic>.from(e as Map),
          ),
        )
        .toList();
  }

  static String encodeList(List<OfflineBreakRecord> records) {
    final list = records.map((record) => record.toJson()).toList();
    return jsonEncode(list);
  }
}
