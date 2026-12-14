import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:on_hrm/core/utils/logger.dart';
import 'package:on_hrm/data/repositories/check_in_check_out/check_in_check_out_repository.dart';
import 'package:on_hrm/data/repositories/break_start_end/break_start_end_repository.dart';
import 'package:on_hrm/data/service/api_response.dart';

/// Priority levels for sync operations
enum SyncPriority {
  critical(0), // Emergencies, incidents, safety-critical data
  high(1),     // Attendance, check-ins, check-outs
  medium(2),   // Breaks, leaves, expense claims
  low(3);      // Non-critical updates, logs, analytics

  final int value;
  const SyncPriority(this.value);
}

/// Sync item representing a record to be synced
class SyncItem {
  final String id;
  final String type; // 'attendance', 'break', 'leave', etc.
  final SyncPriority priority;
  final DateTime createdAt;
  final Map<String, dynamic> data;
  final int sizeInBytes;
  int retryCount;
  DateTime? lastRetryAt;

  SyncItem({
    required this.id,
    required this.type,
    required this.priority,
    required this.createdAt,
    required this.data,
    required this.sizeInBytes,
    this.retryCount = 0,
    this.lastRetryAt,
  });

  /// Calculate retry delay using exponential backoff
  Duration get retryDelay {
    if (retryCount == 0) return Duration.zero;
    // Exponential backoff: 2^retryCount seconds, max 5 minutes
    final seconds = (2 << (retryCount - 1)).clamp(1, 300);
    return Duration(seconds: seconds);
  }

  /// Check if item is ready to retry
  bool get canRetry {
    if (lastRetryAt == null) return true;
    return DateTime.now().difference(lastRetryAt!) >= retryDelay;
  }

  /// Increment retry counter
  void incrementRetry() {
    retryCount++;
    lastRetryAt = DateTime.now();
  }
}

/// Sync result status
enum SyncStatus {
  success,
  failure,
  conflict,
  networkError,
  serverError,
}

/// Result of a sync operation
class SyncResult {
  final SyncItem item;
  final SyncStatus status;
  final String? errorMessage;
  final Map<String, dynamic>? conflictData;

  SyncResult({
    required this.item,
    required this.status,
    this.errorMessage,
    this.conflictData,
  });

  bool get isSuccess => status == SyncStatus.success;
  bool get needsRetry =>
      status == SyncStatus.networkError || status == SyncStatus.serverError;
  bool get hasConflict => status == SyncStatus.conflict;
}

/// Connection type for bandwidth-aware syncing
enum ConnectionType {
  wifi,
  mobile,
  ethernet,
  none,
}

/// Smart Sync Service - Intelligently syncs offline data
class SmartSyncService {
  static final SmartSyncService _instance = SmartSyncService._internal();
  factory SmartSyncService() => _instance;
  SmartSyncService._internal();

  final List<SyncItem> _syncQueue = [];
  final List<SyncResult> _syncHistory = [];
  bool _isSyncing = false;
  ConnectionType _connectionType = ConnectionType.none;

  // Configuration
  static const int maxRetries = 5;
  static const int batchSizeWifi = 10;
  static const int batchSizeMobile = 3;
  static const int maxBatchSizeBytes = 1024 * 1024; // 1MB

  // Streams for UI updates
  final _syncProgressController = StreamController<SyncProgress>.broadcast();
  final _syncStatusController = StreamController<String>.broadcast();
  final _syncResultController = StreamController<SyncResult>.broadcast();

  Stream<SyncProgress> get syncProgressStream => _syncProgressController.stream;
  Stream<String> get syncStatusStream => _syncStatusController.stream;
  Stream<SyncResult> get syncResultStream => _syncResultController.stream;

  /// Initialize sync service
  Future<void> initialize() async {
    await _updateConnectionType();
    _startConnectionMonitoring();
    Logger.d('🔄 SmartSyncService initialized');
  }

  /// Add item to sync queue
  void addToQueue(SyncItem item) {
    _syncQueue.add(item);
    _sortQueueByPriority();
    Logger.d('➕ Added ${item.type} to sync queue (Priority: ${item.priority.name})');

    // Auto-trigger sync if connected
    if (_connectionType != ConnectionType.none && !_isSyncing) {
      startSync();
    }
  }

  /// Add multiple items to sync queue
  void addBatchToQueue(List<SyncItem> items) {
    _syncQueue.addAll(items);
    _sortQueueByPriority();
    Logger.d('➕ Added ${items.length} items to sync queue');

    if (_connectionType != ConnectionType.none && !_isSyncing) {
      startSync();
    }
  }

  /// Start syncing process
  Future<void> startSync() async {
    if (_isSyncing) {
      Logger.d('⏸️ Sync already in progress');
      return;
    }

    if (_syncQueue.isEmpty) {
      Logger.d('✅ Sync queue is empty');
      return;
    }

    if (_connectionType == ConnectionType.none) {
      Logger.d('📵 No internet connection, sync paused');
      _updateStatus('Waiting for internet connection...');
      return;
    }

    _isSyncing = true;
    _updateStatus('Syncing ${_syncQueue.length} items...');
    Logger.d('🚀 Starting smart sync (${_syncQueue.length} items)');

    try {
      while (_syncQueue.isNotEmpty && _connectionType != ConnectionType.none) {
        // Get next batch based on connection type
        final batch = _getNextBatch();
        if (batch.isEmpty) break;

        Logger.d('📦 Syncing batch of ${batch.length} items');

        // Process batch in parallel with rate limiting
        await _processBatch(batch);

        // Small delay between batches to prevent overwhelming the server
        await Future.delayed(const Duration(milliseconds: 500));
      }

      Logger.d('✅ Sync completed successfully');
      _updateStatus('All items synced successfully');
    } catch (error) {
      Logger.e('❌ Sync error: $error');
      _updateStatus('Sync error: $error');
    } finally {
      _isSyncing = false;
      _cleanupHistory();
    }
  }

  /// Get next batch of items to sync
  List<SyncItem> _getNextBatch() {
    final batchSize = _connectionType == ConnectionType.wifi
        ? batchSizeWifi
        : batchSizeMobile;

    final batch = <SyncItem>[];
    int totalSize = 0;

    for (final item in _syncQueue) {
      // Skip items that can't retry yet
      if (!item.canRetry) continue;

      // Stop if batch is full
      if (batch.length >= batchSize) break;

      // Stop if batch size exceeds limit (only for mobile)
      if (_connectionType == ConnectionType.mobile &&
          totalSize + item.sizeInBytes > maxBatchSizeBytes) {
        break;
      }

      batch.add(item);
      totalSize += item.sizeInBytes;
    }

    return batch;
  }

  /// Process a batch of sync items
  Future<void> _processBatch(List<SyncItem> batch) async {
    final results = await Future.wait(
      batch.map((item) => _syncItem(item)),
    );

    // Process results
    for (final result in results) {
      // Emit sync result to listeners
      _syncResultController.add(result);

      if (result.isSuccess) {
        _syncQueue.remove(result.item);
        _syncHistory.add(result);
        Logger.d('✅ Synced ${result.item.type} successfully');
      } else if (result.needsRetry && result.item.retryCount < maxRetries) {
        result.item.incrementRetry();
        Logger.d('🔄 Retry ${result.item.retryCount}/$maxRetries for ${result.item.type}');
      } else if (result.hasConflict) {
        // Handle conflict - for now, remove from queue and log
        _syncQueue.remove(result.item);
        Logger.w('⚠️ Conflict detected for ${result.item.type}');
        // TODO: Implement conflict resolution UI
      } else {
        // Max retries exceeded, remove from queue
        _syncQueue.remove(result.item);
        Logger.e('❌ Failed to sync ${result.item.type} after $maxRetries retries');
      }
    }

    // Update progress
    _updateProgress();
  }

  /// Sync a single item with actual API calls
  Future<SyncResult> _syncItem(SyncItem item) async {
    try {
      Logger.d('🔄 Syncing ${item.type} item: ${item.id}');

      final ApiResponse<dynamic> response;

      switch (item.type) {
        case 'attendance_check_in':
          response = await CheckInCheckOutRepository.checkInAPI(
            latitude: item.data['latitude'] as String,
            longitude: item.data['longitude'] as String,
            reason: item.data['reason'] as String? ?? '',
            selfieImagePath: item.data['selfiePath'] as String?,
            utcDate: item.data['utcDate'] as String,
            utcTime: item.data['utcTime'] as String,
            timeZone: item.data['timeZone'] as String?,
            timeZoneOffset: item.data['timeZoneOffset'] as String?,
            timeZoneOffsetMinutes: item.data['timeZoneOffsetMinutes'] as int?,
          );
          break;

        case 'attendance_check_out':
          response = await CheckInCheckOutRepository.checkOutAPI(
            latitude: item.data['latitude'] as String,
            longitude: item.data['longitude'] as String,
            reason: item.data['reason'] as String? ?? '',
            selfieImagePath: item.data['selfiePath'] as String?,
            utcDate: item.data['utcDate'] as String,
            utcTime: item.data['utcTime'] as String,
            timeZone: item.data['timeZone'] as String?,
            timeZoneOffset: item.data['timeZoneOffset'] as String?,
            timeZoneOffsetMinutes: item.data['timeZoneOffsetMinutes'] as int?,
          );
          break;

        case 'break_start':
          response = await BreakStartEndRepository.breakStartAPI(
            remark: item.data['remark'] as String? ?? '',
            utcDate: item.data['utcDate'] as String,
            utcTime: item.data['utcTime'] as String,
            timeZone: item.data['timeZone'] as String?,
            timeZoneOffset: item.data['timeZoneOffset'] as String?,
            timeZoneOffsetMinutes: item.data['timeZoneOffsetMinutes'] as int?,
          );
          break;

        case 'break_end':
          response = await BreakStartEndRepository.breakEndAPI(
            remark: item.data['remark'] as String? ?? '',
            utcDate: item.data['utcDate'] as String,
            utcTime: item.data['utcTime'] as String,
            timeZone: item.data['timeZone'] as String?,
            timeZoneOffset: item.data['timeZoneOffset'] as String?,
            timeZoneOffsetMinutes: item.data['timeZoneOffsetMinutes'] as int?,
          );
          break;

        default:
          Logger.w('⚠️ Unknown sync item type: ${item.type}');
          return SyncResult(
            item: item,
            status: SyncStatus.failure,
            errorMessage: 'Unknown item type: ${item.type}',
          );
      }

      // Check if API call was successful
      if (response.result ?? false) {
        Logger.d('✅ Successfully synced ${item.type}: ${item.id}');
        return SyncResult(
          item: item,
          status: SyncStatus.success,
        );
      } else {
        final errorMessage = response.message ?? 'Unknown error occurred';
        Logger.w('❌ Failed to sync ${item.type}: $errorMessage');

        // Check for permanent failures (stale/invalid records)
        final isPermanentFailure = errorMessage.toLowerCase().contains('not found') ||
            errorMessage.toLowerCase().contains('invalid');

        return SyncResult(
          item: item,
          status: isPermanentFailure ? SyncStatus.failure : SyncStatus.serverError,
          errorMessage: errorMessage,
        );
      }
    } on Exception catch (error, stackTrace) {
      Logger.e('❌ Exception syncing ${item.type}: $error');
      Logger.e(stackTrace.toString());

      // Determine if it's a network error or server error
      final isNetworkError = error.toString().toLowerCase().contains('network') ||
          error.toString().toLowerCase().contains('timeout') ||
          error.toString().toLowerCase().contains('connection');

      return SyncResult(
        item: item,
        status: isNetworkError ? SyncStatus.networkError : SyncStatus.serverError,
        errorMessage: error.toString(),
      );
    }
  }

  /// Sort queue by priority, then by creation time
  void _sortQueueByPriority() {
    _syncQueue.sort((a, b) {
      // First, sort by priority (lower value = higher priority)
      final priorityComparison = a.priority.value.compareTo(b.priority.value);
      if (priorityComparison != 0) return priorityComparison;

      // Then sort by creation time (older first)
      return a.createdAt.compareTo(b.createdAt);
    });
  }

  /// Update connection type
  Future<void> _updateConnectionType() async {
    final connectivityResult = await Connectivity().checkConnectivity();

    if (connectivityResult.contains(ConnectivityResult.wifi)) {
      _connectionType = ConnectionType.wifi;
    } else if (connectivityResult.contains(ConnectivityResult.mobile)) {
      _connectionType = ConnectionType.mobile;
    } else if (connectivityResult.contains(ConnectivityResult.ethernet)) {
      _connectionType = ConnectionType.ethernet;
    } else {
      _connectionType = ConnectionType.none;
    }

    Logger.d('📶 Connection type: ${_connectionType.name}');
  }

  /// Monitor connection changes
  void _startConnectionMonitoring() {
    Connectivity().onConnectivityChanged.listen((results) async {
      final oldConnectionType = _connectionType;
      await _updateConnectionType();

      // If connection restored, start syncing
      if (oldConnectionType == ConnectionType.none &&
          _connectionType != ConnectionType.none) {
        Logger.d('🌐 Connection restored, starting sync');
        startSync();
      }
    });
  }

  /// Update sync progress
  void _updateProgress() {
    final total = _syncQueue.length + _syncHistory.length;
    final completed = _syncHistory.length;
    final progress = total > 0 ? completed / total : 1.0;

    _syncProgressController.add(SyncProgress(
      total: total,
      completed: completed,
      progress: progress,
      currentItem: _syncQueue.isNotEmpty ? _syncQueue.first.type : null,
    ));
  }

  /// Update sync status message
  void _updateStatus(String message) {
    _syncStatusController.add(message);
  }

  /// Clean up old history entries
  void _cleanupHistory() {
    // Keep only last 50 entries
    if (_syncHistory.length > 50) {
      _syncHistory.removeRange(0, _syncHistory.length - 50);
    }
  }

  /// Get sync statistics
  SyncStatistics getStatistics() {
    return SyncStatistics(
      queueSize: _syncQueue.length,
      syncedCount: _syncHistory.length,
      pendingCritical: _syncQueue.where((i) => i.priority == SyncPriority.critical).length,
      pendingHigh: _syncQueue.where((i) => i.priority == SyncPriority.high).length,
      pendingMedium: _syncQueue.where((i) => i.priority == SyncPriority.medium).length,
      pendingLow: _syncQueue.where((i) => i.priority == SyncPriority.low).length,
      connectionType: _connectionType,
      isSyncing: _isSyncing,
    );
  }

  /// Clear all sync data
  void clear() {
    _syncQueue.clear();
    _syncHistory.clear();
    Logger.d('🗑️ Sync queue and history cleared');
  }

  /// Dispose resources
  void dispose() {
    _syncProgressController.close();
    _syncStatusController.close();
    _syncResultController.close();
  }
}

/// Sync progress data
class SyncProgress {
  final int total;
  final int completed;
  final double progress;
  final String? currentItem;

  SyncProgress({
    required this.total,
    required this.completed,
    required this.progress,
    this.currentItem,
  });
}

/// Sync statistics
class SyncStatistics {
  final int queueSize;
  final int syncedCount;
  final int pendingCritical;
  final int pendingHigh;
  final int pendingMedium;
  final int pendingLow;
  final ConnectionType connectionType;
  final bool isSyncing;

  SyncStatistics({
    required this.queueSize,
    required this.syncedCount,
    required this.pendingCritical,
    required this.pendingHigh,
    required this.pendingMedium,
    required this.pendingLow,
    required this.connectionType,
    required this.isSyncing,
  });
}
