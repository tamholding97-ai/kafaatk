import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:intl/intl.dart';
import 'package:on_hrm/core/services/connectivity_service.dart';
import 'package:on_hrm/data/local/offline_attendance_storage.dart';
import 'package:on_hrm/data/repositories/check_in_check_out/check_in_check_out_repository.dart';
import 'package:on_hrm/data/service/api_response.dart';
import 'package:uuid/uuid.dart';
import 'package:on_hrm/core/utils/attendance_timestamp_helper.dart';

class OfflineModeProvider extends ChangeNotifier {
  OfflineModeProvider({
    ConnectivityService? connectivityService,
    OfflineAttendanceStorage? storage,
  }) : _connectivityService = connectivityService ?? ConnectivityService(),
       _storage = storage ?? OfflineAttendanceStorage();

  final ConnectivityService _connectivityService;
  final OfflineAttendanceStorage _storage;
  final Uuid _uuid = const Uuid();

  StreamSubscription<NetworkStatus>? _subscription;

  List<OfflineAttendanceRecord> _records = <OfflineAttendanceRecord>[];
  bool _isOnline = true;
  bool _isSyncing = false;
  bool _hasInitialized = false;
  String? _lastSyncError;
  int _lastSyncSuccessCount = 0;
  int _lastSyncFailureCount = 0;
  int _syncToken = 0;

  bool get isOnline => _isOnline;
  bool get isSyncing => _isSyncing;
  bool get hasPendingRecords => pendingRecords.isNotEmpty;
  String? get lastSyncError => _lastSyncError;
  int get lastSyncSuccessCount => _lastSyncSuccessCount;
  int get lastSyncFailureCount => _lastSyncFailureCount;
  int get syncToken => _syncToken;
  List<OfflineAttendanceRecord> get records =>
      List<OfflineAttendanceRecord>.unmodifiable(_records);

  List<OfflineAttendanceRecord> get pendingRecords =>
      _records
          .where((OfflineAttendanceRecord record) => record.isPending)
          .toList()
        ..sort(
          (OfflineAttendanceRecord a, OfflineAttendanceRecord b) =>
              a.createdAt.compareTo(b.createdAt),
        );

  List<OfflineAttendanceRecord> get syncedRecords =>
      _records
          .where((OfflineAttendanceRecord record) => !record.isPending)
          .toList()
        ..sort(
          (OfflineAttendanceRecord a, OfflineAttendanceRecord b) =>
              (b.syncedAt ?? b.createdAt).compareTo(a.syncedAt ?? a.createdAt),
        );

  Future<void> initialize() async {
    if (_hasInitialized) {
      return;
    }

    _records = await _storage.loadRecords();
    final initialStatus = await _connectivityService.initialize();
    _isOnline = initialStatus == NetworkStatus.online;
    _hasInitialized = true;
    notifyListeners();

    // Delay auto-sync on initialization to prevent immediate API calls on app startup
    // This allows the app to fully load before syncing offline records
    if (_isOnline && hasPendingRecords) {
      Future.delayed(const Duration(seconds: 2), () {
        if (_isOnline && hasPendingRecords) {
          unawaited(syncPendingRecords());
        }
      });
    }

    _subscription = _connectivityService.statusStream.listen(
      (NetworkStatus status) async {
        final bool newOnlineState = status == NetworkStatus.online;
        if (_isOnline != newOnlineState) {
          _isOnline = newOnlineState;
          notifyListeners();

          if (_isOnline) {
            await syncPendingRecords();
          }
        }
      },
      onError: (_) {
        _isOnline = false;
        notifyListeners();
      },
    );
  }

  Future<OfflineAttendanceRecord> saveOfflineAttendance({
    required OfflineAttendanceAction action,
    required double latitude,
    required double longitude,
    String? reason,
    String? selfiePath,
  }) async {
    final AttendanceTimestampPayload timestampPayload =
        await AttendanceTimestampHelper.generate();

    final record = OfflineAttendanceRecord(
      id: _uuid.v4(),
      action: action,
      createdAt: timestampPayload.localDateTime,
      latitude: latitude,
      longitude: longitude,
      reason: reason,
      selfiePath: selfiePath,
      utcTimestamp: timestampPayload.utcDateTime,
      utcDate: timestampPayload.utcDate,
      utcTime: timestampPayload.utcTime,
      timeZone: timestampPayload.timeZone,
      timeZoneOffset: timestampPayload.timeZoneOffset,
      timeZoneOffsetMinutes: timestampPayload.timeZoneOffsetMinutes,
      // Stamp the owner at QUEUE time, not sync time. This is the whole fix:
      // the server used to infer the employee from whichever bearer token was
      // on disk when the punch was eventually flushed, which could be a
      // different person entirely.
      ownerTenant: TenantStore.subdomain,
      ownerUserId: TenantStore.userId,
    );

    _records = <OfflineAttendanceRecord>[..._records, record];
    await _storage.addRecord(record);
    notifyListeners();

    if (_isOnline) {
      // Attempt to sync immediately when we regain connectivity between check and save
      unawaited(syncPendingRecords());
    }

    return record;
  }

  Future<void> syncPendingRecords() async {
    if (_isSyncing) {
      return;
    }

    // Never sync without a signed-in session. Cold start arms this before the
    // auth check completes, and a punch flushed with no session would be
    // attributed to whatever token was last left on disk.
    if (!TenantStore.hasTenant || TenantStore.userId == null) {
      return;
    }

    final String? tenant = TenantStore.subdomain;
    final int? userId = TenantStore.userId;

    // Only sync punches queued by THIS workspace and THIS employee.
    //
    // Queue files are already namespaced by tenant+user, so foreign records
    // should not be visible here at all. This is the second lock: a file
    // recovered from a backup, a stale file from an older app version, or any
    // future change to the naming scheme cannot cause someone else's GPS and
    // selfie to be posted under the current employee's identity.
    final List<OfflineAttendanceRecord> pending =
        pendingRecords.where((r) => r.isOwnedBy(tenant, userId)).toList();
    if (pending.isEmpty) {
      _lastSyncError = null;
      _lastSyncFailureCount = 0;
      _lastSyncSuccessCount = 0;
      notifyListeners();
      return;
    }

    _isSyncing = true;
    _lastSyncError = null;
    _lastSyncSuccessCount = 0;
    _lastSyncFailureCount = 0;
    notifyListeners();

    final List<OfflineAttendanceRecord> updatedRecords =
        List<OfflineAttendanceRecord>.from(_records);
    final List<String> recordsToRemove = [];

    for (final OfflineAttendanceRecord record in pending) {
      final int index = updatedRecords.indexWhere(
        (element) => element.id == record.id,
      );
      if (index == -1) {
        continue;
      }

      try {
        ApiResponse<dynamic> response;
        switch (record.action) {
          case OfflineAttendanceAction.checkIn:
            response = await CheckInCheckOutRepository.checkInAPI(
              latitude: record.latitude.toString(),
              longitude: record.longitude.toString(),
              reason: record.reason ?? '',
              selfieImagePath: record.selfiePath,
              utcDate:
                  record.utcDate ??
                  DateFormat(
                    'yyyy-MM-dd',
                  ).format((record.utcTimestamp ?? record.createdAt.toUtc())),
              utcTime:
                  record.utcTime ??
                  DateFormat(
                    'HH:mm',
                  ).format((record.utcTimestamp ?? record.createdAt.toUtc())),
              timeZone: record.timeZone,
              timeZoneOffset:
                  record.timeZoneOffset ??
                  AttendanceTimestampHelper.formatOffset(
                    record.timeZoneOffsetMinutes ??
                        (record.utcTimestamp ?? record.createdAt)
                            .toLocal()
                            .timeZoneOffset
                            .inMinutes,
                  ),
              timeZoneOffsetMinutes:
                  record.timeZoneOffsetMinutes ??
                  (record.utcTimestamp ?? record.createdAt)
                      .toLocal()
                      .timeZoneOffset
                      .inMinutes,
            );
            break;
          case OfflineAttendanceAction.checkOut:
            response = await CheckInCheckOutRepository.checkOutAPI(
              latitude: record.latitude.toString(),
              longitude: record.longitude.toString(),
              reason: record.reason ?? '',
              selfieImagePath: record.selfiePath,
              utcDate:
                  record.utcDate ??
                  DateFormat(
                    'yyyy-MM-dd',
                  ).format((record.utcTimestamp ?? record.createdAt.toUtc())),
              utcTime:
                  record.utcTime ??
                  DateFormat(
                    'HH:mm:ss',
                  ).format((record.utcTimestamp ?? record.createdAt.toUtc())),
              timeZone: record.timeZone,
              timeZoneOffset:
                  record.timeZoneOffset ??
                  AttendanceTimestampHelper.formatOffset(
                    record.timeZoneOffsetMinutes ??
                        (record.utcTimestamp ?? record.createdAt)
                            .toLocal()
                            .timeZoneOffset
                            .inMinutes,
                  ),
              timeZoneOffsetMinutes:
                  record.timeZoneOffsetMinutes ??
                  (record.utcTimestamp ?? record.createdAt)
                      .toLocal()
                      .timeZoneOffset
                      .inMinutes,
            );
            break;
        }

        if (response.result ?? false) {
          updatedRecords[index] = record.copyWith(
            isSynced: true,
            syncedAt: DateTime.now(),
            clearFailureReason: true,
          );
          _lastSyncSuccessCount += 1;
        } else {
          final failureMessage =
              response.message ?? 'Failed to sync attendance record.';

          // Mark records as permanently failed if they fail with "Attendance not found!"
          // These are likely stale/invalid records that shouldn't be retried
          final isPermanentlyFailed = failureMessage.toLowerCase().contains(
            'attendance not found',
          );

          if (isPermanentlyFailed) {
            // Mark for removal - remove after iteration to avoid index issues
            recordsToRemove.add(record.id);
            debugPrint(
              'Marked permanently failed offline record for removal: ${record.id} - $failureMessage',
            );
          } else {
            updatedRecords[index] = record.copyWith(
              failureReason: failureMessage,
            );
            _lastSyncFailureCount += 1;
            _lastSyncError ??= failureMessage;
          }
        }
      } catch (error, stackTrace) {
        debugPrint('Failed to sync offline record ${record.id}: $error');
        debugPrint(stackTrace.toString());
        updatedRecords[index] = record.copyWith(
          failureReason: error.toString(),
        );
        _lastSyncFailureCount += 1;
        _lastSyncError = error.toString();
      }
    }

    // Remove permanently failed records
    updatedRecords.removeWhere((record) => recordsToRemove.contains(record.id));
    for (final String id in recordsToRemove) {
      await _storage.removeRecord(id);
    }

    _records = updatedRecords;
    await _storage.saveRecords(_records);
    await _storage.clearSyncedHistory();
    _records = List<OfflineAttendanceRecord>.from(await _storage.loadRecords());

    if (_lastSyncSuccessCount > 0 || _lastSyncFailureCount > 0) {
      _syncToken += 1;
    }

    _isSyncing = false;
    notifyListeners();
  }

  Future<void> removeRecord(String id) async {
    _records = _records.where((record) => record.id != id).toList();
    await _storage.removeRecord(id);
    notifyListeners();
  }

  @override
  void dispose() {
    unawaited(_subscription?.cancel());
    unawaited(_connectivityService.dispose());
    super.dispose();
  }
}
