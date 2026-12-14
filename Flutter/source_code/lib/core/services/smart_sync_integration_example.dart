import 'package:flutter/foundation.dart';
import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';
import 'package:on_hrm/core/services/offline_sync_coordinator.dart';
import 'package:on_hrm/core/services/smart_sync_service.dart';

/// ============================================================================
/// EXAMPLE 1: App-Level Integration (Recommended)
/// ============================================================================
///
/// This shows how to set up the SmartSync system at the app level,
/// making it available throughout your application.

class AppWithSmartSync {
  late final OfflineSyncCoordinator _syncCoordinator;

  Future<void> initialize() async {
    // 1. Create and initialize the sync coordinator
    _syncCoordinator = OfflineSyncCoordinator();
    await _syncCoordinator.initialize();

    // 2. Load any existing pending records and queue them
    await _syncCoordinator.loadAndQueuePendingRecords();

    // 3. Listen to sync progress for UI updates (optional)
    _syncCoordinator.syncProgressStream.listen((progress) {
      if (kDebugMode) {
        print('📊 Sync Progress: ${progress.completed}/${progress.total}');
      }
      // Update UI with progress
    });

    _syncCoordinator.syncStatusStream.listen((status) {
      if (kDebugMode) {
        print('📢 Sync Status: $status');
      }
      // Show status message to user
    });
  }

  /// Make coordinator available to providers
  OfflineSyncCoordinator get syncCoordinator => _syncCoordinator;
}

/// ============================================================================
/// EXAMPLE 2: Provider Integration
/// ============================================================================
///
/// This shows how to update your providers to use SmartSync instead of
/// direct API calls for syncing.

class OfflineModeProviderWithSmartSync {
  final OfflineSyncCoordinator _syncCoordinator;

  OfflineModeProviderWithSmartSync({
    required OfflineSyncCoordinator syncCoordinator,
  }) : _syncCoordinator = syncCoordinator;

  /// Save offline attendance and automatically queue for smart sync
  Future<OfflineAttendanceRecord> saveOfflineAttendance({
    required OfflineAttendanceAction action,
    required double latitude,
    required double longitude,
    String? reason,
    String? selfiePath,
  }) async {
    // 1. Create and save the record locally (existing logic)
    final record = OfflineAttendanceRecord(
      id: 'unique-id', // Use UUID
      action: action,
      createdAt: DateTime.now(),
      latitude: latitude,
      longitude: longitude,
      reason: reason,
      selfiePath: selfiePath,
      // ... other fields
    );

    // 2. Save to local storage (existing logic)
    // await _storage.addRecord(record);

    // 3. Queue for smart sync (NEW - replaces direct sync)
    _syncCoordinator.queueAttendanceRecord(record);

    // 4. No need to manually trigger sync - SmartSync handles it automatically!

    return record;
  }

  /// Manual sync trigger (for pull-to-refresh)
  Future<void> syncPendingRecords() async {
    // OLD WAY (commented out):
    // for (final record in pendingRecords) {
    //   await CheckInCheckOutRepository.checkInAPI(...);
    // }

    // NEW WAY:
    await _syncCoordinator.loadAndQueuePendingRecords();
    await _syncCoordinator.startSync();
  }

  /// Get sync statistics for UI
  SyncStatistics getSyncStats() {
    return _syncCoordinator.getSyncStatistics();
  }
}

/// ============================================================================
/// EXAMPLE 3: UI Integration
/// ============================================================================
///
/// This shows how to display sync status and progress in your UI.

class OfflineAttendanceScreenWithSmartSync {
  final OfflineSyncCoordinator _syncCoordinator;

  OfflineAttendanceScreenWithSmartSync({
    required OfflineSyncCoordinator syncCoordinator,
  }) : _syncCoordinator = syncCoordinator;

  /// Widget method that shows sync progress
  void buildSyncStatusWidget() {
    // Listen to progress stream
    _syncCoordinator.syncProgressStream.listen((progress) {
      if (progress.total > 0) {
        final percentage = (progress.progress * 100).toInt();
        if (kDebugMode) {
          print('Syncing: $percentage% (${progress.completed}/${progress.total})');
        }

        if (progress.currentItem != null) {
          if (kDebugMode) {
            print('Currently syncing: ${progress.currentItem}');
          }
        }
      }
    });

    // Get current statistics
    final stats = _syncCoordinator.getSyncStatistics();
    if (kDebugMode) {
      print('Queue size: ${stats.queueSize}');
      print('Connection: ${stats.connectionType.name}');
      print('Is syncing: ${stats.isSyncing}');
      print('Pending critical: ${stats.pendingCritical}');
      print('Pending high: ${stats.pendingHigh}');
      print('Pending medium: ${stats.pendingMedium}');
      print('Pending low: ${stats.pendingLow}');
    }

  }

  /// Handle pull-to-refresh
  Future<void> handleRefresh() async {
    await _syncCoordinator.loadAndQueuePendingRecords();
    await _syncCoordinator.startSync();
  }
}

/// ============================================================================
/// EXAMPLE 4: Advanced Usage - Custom Priority
/// ============================================================================
///
/// This shows how to use custom priorities for different types of records.

class AdvancedSmartSyncUsage {
  final SmartSyncService _smartSync = SmartSyncService();

  Future<void> demonstrateCustomPriorities() async {
    await _smartSync.initialize();

    // Emergency incident - CRITICAL priority
    final emergencyItem = SyncItem(
      id: 'emergency-001',
      type: 'attendance_check_in',
      priority: SyncPriority.critical, // Will sync first!
      createdAt: DateTime.now(),
      data: {/* ... */},
      sizeInBytes: 1024,
    );

    // Regular check-in - HIGH priority
    final checkInItem = SyncItem(
      id: 'checkin-001',
      type: 'attendance_check_in',
      priority: SyncPriority.high,
      createdAt: DateTime.now(),
      data: {/* ... */},
      sizeInBytes: 1024,
    );

    // Break - MEDIUM priority
    final breakItem = SyncItem(
      id: 'break-001',
      type: 'break_start',
      priority: SyncPriority.medium,
      createdAt: DateTime.now(),
      data: {/* ... */},
      sizeInBytes: 512,
    );

    // Analytics event - LOW priority
    final analyticsItem = SyncItem(
      id: 'analytics-001',
      type: 'analytics_event',
      priority: SyncPriority.low, // Will sync last
      createdAt: DateTime.now(),
      data: {/* ... */},
      sizeInBytes: 256,
    );

    // Add all items
    _smartSync.addBatchToQueue([
      emergencyItem,
      checkInItem,
      breakItem,
      analyticsItem,
    ]);

    // They will be synced in priority order: emergency → check-in → break → analytics
    await _smartSync.startSync();
  }
}

/// ============================================================================
/// EXAMPLE 5: Migration Guide - Side-by-Side Comparison
/// ============================================================================

class MigrationComparison {
  // ========== OLD WAY (Direct API calls in provider) ==========

  void oldSyncApproach() async {
    /*
    // Old OfflineModeProvider.syncPendingRecords():
    for (final record in pendingRecords) {
      try {
        final response = await CheckInCheckOutRepository.checkInAPI(
          latitude: record.latitude.toString(),
          longitude: record.longitude.toString(),
          reason: record.reason ?? '',
          // ... other parameters
        );

        if (response.result ?? false) {
          // Mark as synced
          record = record.copyWith(isSynced: true);
        } else {
          // Handle error
          record = record.copyWith(failureReason: response.message);
        }
      } catch (error) {
        // Handle exception
      }
    }

    // Downsides:
    // - No priority handling
    // - No bandwidth awareness
    // - No smart batching
    // - Simple retry logic
    // - Manual queue management
    */
  }

  // ========== NEW WAY (SmartSync via Coordinator) ==========

  void newSyncApproach(OfflineSyncCoordinator coordinator) async {
    // 1. Save record
    // final record = OfflineAttendanceRecord(/* ... */);

    // 2. Queue it (SmartSync handles everything else)
    // coordinator.queueAttendanceRecord(record);

    // Benefits:
    // ✅ Priority-based syncing
    // ✅ Bandwidth-aware batching
    // ✅ Exponential backoff retry
    // ✅ Connection monitoring
    // ✅ Progress tracking
    // ✅ Automatic queue management

    // Manual trigger if needed
    await coordinator.startSync();
  }
}

/// ============================================================================
/// EXAMPLE 6: Complete Integration Flow
/// ============================================================================

class CompleteIntegrationExample {
  late final OfflineSyncCoordinator _coordinator;

  /// Step 1: Initialize in main.dart or app startup
  Future<void> initializeApp() async {
    _coordinator = OfflineSyncCoordinator();
    await _coordinator.initialize();

    // Load existing pending records
    await _coordinator.loadAndQueuePendingRecords();

    // Set up listeners
    _setupListeners();
  }

  /// Step 2: Set up sync listeners
  void _setupListeners() {
    _coordinator.syncProgressStream.listen((progress) {
      // Update progress bar in UI
      if (kDebugMode) {
        print('Progress: ${(progress.progress * 100).toInt()}%');
      }
    });

    _coordinator.syncStatusStream.listen((status) {
      // Show status message to user
      if (kDebugMode) {
        print('Status: $status');
      }
    });
  }

  /// Step 3: Save records and auto-queue
  Future<void> handleCheckIn({
    required double lat,
    required double lng,
    required String reason,
  }) async {
    // Create record
    final record = OfflineAttendanceRecord(
      id: 'id',
      action: OfflineAttendanceAction.checkIn,
      createdAt: DateTime.now(),
      latitude: lat,
      longitude: lng,
      reason: reason,
    );

    // Save to local storage
    // await storage.addRecord(record);

    // Queue for sync - SmartSync takes over from here
    _coordinator.queueAttendanceRecord(record);

    // Show feedback to user
    if (kDebugMode) {
      print('✅ Check-in saved and queued for sync');
    }
  }

  /// Step 4: Handle manual sync (e.g., pull-to-refresh)
  Future<void> handleManualSync() async {
    await _coordinator.loadAndQueuePendingRecords();
    await _coordinator.startSync();
  }

  /// Step 5: Get sync statistics for display
  Map<String, dynamic> getSyncInfo() {
    final stats = _coordinator.getSyncStatistics();
    return {
      'queue_size': stats.queueSize,
      'synced_count': stats.syncedCount,
      'is_syncing': stats.isSyncing,
      'connection': stats.connectionType.name,
      'pending_critical': stats.pendingCritical,
      'pending_high': stats.pendingHigh,
      'pending_medium': stats.pendingMedium,
      'pending_low': stats.pendingLow,
    };
  }
}

/// ============================================================================
/// SUMMARY
/// ============================================================================
///
/// Key Points:
///
/// 1. **Initialization**: Create OfflineSyncCoordinator at app startup
/// 2. **Saving Records**: Queue records after saving to local storage
/// 3. **Auto-Sync**: SmartSync automatically syncs when online
/// 4. **Manual Sync**: Call coordinator.loadAndQueuePendingRecords() for refresh
/// 5. **Progress**: Listen to streams for real-time updates
/// 6. **Statistics**: Get sync stats for UI display
///
/// Migration Path:
///
/// 1. Add SmartSync files (already done)
/// 2. Initialize OfflineSyncCoordinator in app startup
/// 3. Update providers to queue records instead of direct sync
/// 4. Update UI to show sync progress
/// 5. Test thoroughly
/// 6. Remove old sync code (optional, can keep as fallback)
///
/// ============================================================================
