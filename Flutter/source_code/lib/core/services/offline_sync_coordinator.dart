import 'dart:async';
import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';
import 'package:on_hrm/core/models/offline/offline_break_record.dart';
import 'package:on_hrm/core/services/smart_sync_service.dart';
import 'package:on_hrm/core/services/sync_item_adapters.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:on_hrm/data/local/offline_attendance_storage.dart';
import 'package:on_hrm/data/local/offline_break_storage.dart';

/// Coordinator that integrates SmartSyncService with offline providers
/// This bridges the gap between the smart sync engine and local storage
class OfflineSyncCoordinator {
  OfflineSyncCoordinator({
    SmartSyncService? smartSyncService,
    OfflineAttendanceStorage? attendanceStorage,
    OfflineBreakStorage? breakStorage,
  })  : _smartSyncService = smartSyncService ?? SmartSyncService(),
        _attendanceStorage = attendanceStorage ?? OfflineAttendanceStorage(),
        _breakStorage = breakStorage ?? OfflineBreakStorage();

  final SmartSyncService _smartSyncService;
  final OfflineAttendanceStorage _attendanceStorage;
  final OfflineBreakStorage _breakStorage;

  StreamSubscription<SyncResult>? _syncResultSubscription;
  bool _isInitialized = false;

  // Track sync statistics
  int _attendanceSyncedCount = 0;
  int _attendanceFailedCount = 0;
  int _breakSyncedCount = 0;
  int _breakFailedCount = 0;

  int get attendanceSyncedCount => _attendanceSyncedCount;
  int get attendanceFailedCount => _attendanceFailedCount;
  int get breakSyncedCount => _breakSyncedCount;
  int get breakFailedCount => _breakFailedCount;

  /// Initialize the coordinator
  Future<void> initialize() async {
    if (_isInitialized) {
      Logger.w('OfflineSyncCoordinator already initialized');
      return;
    }

    await _smartSyncService.initialize();

    // Listen to sync results and update local storage
    _syncResultSubscription = _smartSyncService.syncResultStream.listen(
      _handleSyncResult,
      onError: (error) {
        Logger.e('❌ Sync result stream error: $error');
      },
    );

    _isInitialized = true;
    Logger.d('✅ OfflineSyncCoordinator initialized');
  }

  /// Handle sync result from SmartSyncService
  Future<void> _handleSyncResult(SyncResult result) async {
    Logger.d(
      '📊 Handling sync result for ${result.item.type}: ${result.status.name}',
    );

    try {
      if (result.item.type.startsWith('attendance_')) {
        await _handleAttendanceSyncResult(result);
      } else if (result.item.type.startsWith('break_')) {
        await _handleBreakSyncResult(result);
      }
    } catch (error) {
      Logger.e('❌ Error handling sync result: $error');
    }
  }

  /// Handle attendance sync result
  Future<void> _handleAttendanceSyncResult(SyncResult result) async {
    final records = await _attendanceStorage.loadRecords();
    final index = records.indexWhere((r) => r.id == result.item.id);

    if (index == -1) {
      Logger.w('⚠️ Attendance record not found in storage: ${result.item.id}');
      return;
    }

    if (result.isSuccess) {
      // Mark record as synced
      records[index] = records[index].copyWith(
        isSynced: true,
        syncedAt: DateTime.now(),
        clearFailureReason: true,
      );
      await _attendanceStorage.saveRecords(records);
      _attendanceSyncedCount++;
      Logger.d('✅ Marked attendance record as synced: ${result.item.id}');
    } else if (result.status == SyncStatus.failure) {
      // Permanent failure - remove record
      records.removeAt(index);
      await _attendanceStorage.saveRecords(records);
      _attendanceFailedCount++;
      Logger.w(
        '⚠️ Removed permanently failed attendance record: ${result.item.id}',
      );
    } else if (!result.needsRetry || result.item.retryCount >= SmartSyncService.maxRetries) {
      // Max retries exceeded - remove record
      records.removeAt(index);
      await _attendanceStorage.saveRecords(records);
      _attendanceFailedCount++;
      Logger.e(
        '❌ Removed attendance record after max retries: ${result.item.id}',
      );
    } else {
      // Temporary failure - update failure reason
      records[index] = records[index].copyWith(
        failureReason: result.errorMessage ?? 'Sync failed',
      );
      await _attendanceStorage.saveRecords(records);
      Logger.d('🔄 Updated attendance record with failure: ${result.item.id}');
    }
  }

  /// Handle break sync result
  Future<void> _handleBreakSyncResult(SyncResult result) async {
    final records = await _breakStorage.loadRecords();
    final index = records.indexWhere((r) => r.id == result.item.id);

    if (index == -1) {
      Logger.w('⚠️ Break record not found in storage: ${result.item.id}');
      return;
    }

    if (result.isSuccess) {
      // Mark record as synced
      records[index] = records[index].copyWith(
        isSynced: true,
        syncedAt: DateTime.now(),
        clearFailureReason: true,
      );
      await _breakStorage.saveRecords(records);
      _breakSyncedCount++;
      Logger.d('✅ Marked break record as synced: ${result.item.id}');
    } else if (result.status == SyncStatus.failure) {
      // Permanent failure - remove record
      records.removeAt(index);
      await _breakStorage.saveRecords(records);
      _breakFailedCount++;
      Logger.w('⚠️ Removed permanently failed break record: ${result.item.id}');
    } else if (!result.needsRetry || result.item.retryCount >= SmartSyncService.maxRetries) {
      // Max retries exceeded - remove record
      records.removeAt(index);
      await _breakStorage.saveRecords(records);
      _breakFailedCount++;
      Logger.e('❌ Removed break record after max retries: ${result.item.id}');
    } else {
      // Temporary failure - update failure reason
      records[index] = records[index].copyWith(
        failureReason: result.errorMessage ?? 'Sync failed',
      );
      await _breakStorage.saveRecords(records);
      Logger.d('🔄 Updated break record with failure: ${result.item.id}');
    }
  }

  /// Queue attendance record for syncing
  void queueAttendanceRecord(OfflineAttendanceRecord record) {
    final syncItem = SyncItemAdapters.fromAttendanceRecord(record);
    _smartSyncService.addToQueue(syncItem);
    Logger.d('➕ Queued attendance record for sync: ${record.id}');
  }

  /// Queue break record for syncing
  void queueBreakRecord(OfflineBreakRecord record) {
    final syncItem = SyncItemAdapters.fromBreakRecord(record);
    _smartSyncService.addToQueue(syncItem);
    Logger.d('➕ Queued break record for sync: ${record.id}');
  }

  /// Queue multiple attendance records
  void queueAttendanceRecords(List<OfflineAttendanceRecord> records) {
    final syncItems = SyncItemAdapters.fromAttendanceRecords(records);
    _smartSyncService.addBatchToQueue(syncItems);
    Logger.d('➕ Queued ${records.length} attendance records for sync');
  }

  /// Queue multiple break records
  void queueBreakRecords(List<OfflineBreakRecord> records) {
    final syncItems = SyncItemAdapters.fromBreakRecords(records);
    _smartSyncService.addBatchToQueue(syncItems);
    Logger.d('➕ Queued ${records.length} break records for sync');
  }

  /// Start syncing all queued items
  Future<void> startSync() async {
    await _smartSyncService.startSync();
  }

  /// Load pending records from storage and queue them for sync
  Future<void> loadAndQueuePendingRecords() async {
    Logger.d('📂 Loading pending records from storage...');

    // Load and queue attendance records
    final attendanceRecords = await _attendanceStorage.loadRecords();
    final pendingAttendance = attendanceRecords.where((r) => r.isPending).toList();
    if (pendingAttendance.isNotEmpty) {
      queueAttendanceRecords(pendingAttendance);
    }

    // Load and queue break records
    final breakRecords = await _breakStorage.loadRecords();
    final pendingBreaks = breakRecords.where((r) => r.isPending).toList();
    if (pendingBreaks.isNotEmpty) {
      queueBreakRecords(pendingBreaks);
    }

    Logger.d(
      '📊 Loaded ${pendingAttendance.length} attendance and ${pendingBreaks.length} break records',
    );
  }

  /// Get sync statistics from SmartSyncService
  SyncStatistics getSyncStatistics() {
    return _smartSyncService.getStatistics();
  }

  /// Get streams for UI updates
  Stream<SyncProgress> get syncProgressStream =>
      _smartSyncService.syncProgressStream;
  Stream<String> get syncStatusStream => _smartSyncService.syncStatusStream;

  /// Reset sync statistics
  void resetStatistics() {
    _attendanceSyncedCount = 0;
    _attendanceFailedCount = 0;
    _breakSyncedCount = 0;
    _breakFailedCount = 0;
  }

  /// Dispose resources
  void dispose() {
    _syncResultSubscription?.cancel();
    Logger.d('🗑️ OfflineSyncCoordinator disposed');
  }
}
