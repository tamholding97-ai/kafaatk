# Smart Sync Service Integration Guide

## Overview

The **SmartSyncService** is an intelligent offline data synchronization system that provides:

- **Priority-based queuing** (Critical → High → Medium → Low)
- **Bandwidth-aware syncing** (Different batch sizes for WiFi vs Mobile)
- **Exponential backoff retry logic** (Automatic retry with increasing delays)
- **Connection monitoring** (Auto-sync when connectivity is restored)
- **Progress tracking** (Real-time sync progress updates)
- **Conflict detection** (Handle sync conflicts gracefully)

## Architecture

```
┌─────────────────────────────────────────┐
│      OfflineAttendanceScreen            │
│      (User Interface)                   │
└─────────────────┬───────────────────────┘
                  │
┌─────────────────▼───────────────────────┐
│   OfflineModeProvider / OfflineBreak    │
│   Provider (State Management)           │
└─────────────────┬───────────────────────┘
                  │
┌─────────────────▼───────────────────────┐
│   OfflineSyncCoordinator                │
│   (Bridges Providers ↔ SmartSync)       │
└─────────────────┬───────────────────────┘
                  │
┌─────────────────▼───────────────────────┐
│   SmartSyncService                      │
│   (Sync Engine with Smart Features)    │
└─────────────────┬───────────────────────┘
                  │
┌─────────────────▼───────────────────────┐
│   API Repositories                      │
│   (CheckInCheckOut / BreakStartEnd)     │
└─────────────────────────────────────────┘
```

## Components

### 1. SmartSyncService
**Location:** `lib/core/services/smart_sync_service.dart`

The core sync engine that manages:
- Sync queue with priority ordering
- Batch processing based on connection type
- Retry logic with exponential backoff
- Connection monitoring and auto-sync

**Key Features:**
- WiFi: Batches of 10 items, larger data size allowed
- Mobile: Batches of 3 items, limited to 1MB per batch
- Max retries: 5 attempts per item
- Exponential backoff: 2^n seconds delay (max 5 minutes)

### 2. SyncItemAdapters
**Location:** `lib/core/services/sync_item_adapters.dart`

Converts offline records to `SyncItem` objects:
- `fromAttendanceRecord()` - Convert attendance records
- `fromBreakRecord()` - Convert break records
- Automatically calculates data size and assigns priority

### 3. OfflineSyncCoordinator
**Location:** `lib/core/services/offline_sync_coordinator.dart`

Bridges the gap between offline providers and SmartSyncService:
- Listens to sync results
- Updates local storage based on sync outcomes
- Manages sync statistics
- Provides unified API for providers

## Integration Guide

### Option 1: Using OfflineSyncCoordinator (Recommended)

```dart
// 1. Initialize the coordinator (in your main.dart or app initialization)
final syncCoordinator = OfflineSyncCoordinator();
await syncCoordinator.initialize();

// 2. Load pending records and start sync
await syncCoordinator.loadAndQueuePendingRecords();

// 3. Queue new records as they're created
final newRecord = OfflineAttendanceRecord(/* ... */);
syncCoordinator.queueAttendanceRecord(newRecord);

// 4. Listen to sync progress (optional, for UI updates)
syncCoordinator.syncProgressStream.listen((progress) {
  print('Sync progress: ${progress.completed}/${progress.total}');
});

// 5. Get sync statistics
final stats = syncCoordinator.getSyncStatistics();
print('Queue size: ${stats.queueSize}');
print('Connection: ${stats.connectionType.name}');
```

### Option 2: Using SmartSyncService Directly

```dart
// 1. Initialize the service
final smartSync = SmartSyncService();
await smartSync.initialize();

// 2. Create a SyncItem
final syncItem = SyncItem(
  id: 'unique-id',
  type: 'attendance_check_in',
  priority: SyncPriority.high,
  createdAt: DateTime.now(),
  data: {
    'latitude': '40.7128',
    'longitude': '-74.0060',
    'reason': 'Regular check-in',
    'utcDate': '2025-12-17',
    'utcTime': '09:00:00',
    // ... other fields
  },
  sizeInBytes: 1024,
);

// 3. Add to queue
smartSync.addToQueue(syncItem);

// 4. Listen to sync results
smartSync.syncResultStream.listen((result) {
  if (result.isSuccess) {
    print('✅ Synced: ${result.item.id}');
  } else {
    print('❌ Failed: ${result.errorMessage}');
  }
});

// 5. Start syncing
await smartSync.startSync();
```

## Priority Levels

Use appropriate priority levels for different types of data:

```dart
enum SyncPriority {
  critical(0),  // Emergencies, incidents, safety-critical data
  high(1),      // Attendance, check-ins, check-outs
  medium(2),    // Breaks, leaves, expense claims
  low(3),       // Non-critical updates, logs, analytics
}
```

**Examples:**
- Emergency alerts: `SyncPriority.critical`
- Check-in/Check-out: `SyncPriority.high`
- Break start/end: `SyncPriority.medium`
- Analytics events: `SyncPriority.low`

## Sync Status Types

```dart
enum SyncStatus {
  success,       // Successfully synced
  failure,       // Permanent failure (won't retry)
  conflict,      // Data conflict detected
  networkError,  // Network issue (will retry)
  serverError,   // Server issue (will retry)
}
```

## Configuration

Edit `SmartSyncService` to customize behavior:

```dart
class SmartSyncService {
  static const int maxRetries = 5;           // Max retry attempts
  static const int batchSizeWifi = 10;       // Items per batch on WiFi
  static const int batchSizeMobile = 3;      // Items per batch on mobile
  static const int maxBatchSizeBytes = 1024 * 1024; // 1MB max per batch
}
```

## Migration from Existing Sync

To migrate from the existing sync logic in providers:

### Before (OfflineModeProvider):
```dart
await syncPendingRecords(); // Old sync method
```

### After (Using Coordinator):
```dart
// In initialization
final syncCoordinator = OfflineSyncCoordinator();
await syncCoordinator.initialize();

// When saving offline record
final record = await saveOfflineAttendance(...);
syncCoordinator.queueAttendanceRecord(record);

// Manual sync trigger
await syncCoordinator.loadAndQueuePendingRecords();
```

## UI Integration Example

```dart
class SyncStatusWidget extends StatelessWidget {
  final OfflineSyncCoordinator coordinator;

  const SyncStatusWidget({required this.coordinator});

  @override
  Widget build(BuildContext context) {
    return StreamBuilder<SyncProgress>(
      stream: coordinator.syncProgressStream,
      builder: (context, snapshot) {
        if (!snapshot.hasData) return SizedBox();

        final progress = snapshot.data!;
        return LinearProgressIndicator(
          value: progress.progress,
          backgroundColor: Colors.grey[200],
          valueColor: AlwaysStoppedAnimation(Colors.blue),
        );
      },
    );
  }
}
```

## Testing

```dart
// Create test instances with mocks
final mockService = SmartSyncService();
final mockStorage = MockOfflineAttendanceStorage();
final coordinator = OfflineSyncCoordinator(
  smartSyncService: mockService,
  attendanceStorage: mockStorage,
);

// Test sync flow
await coordinator.initialize();
coordinator.queueAttendanceRecord(testRecord);
await coordinator.startSync();
```

## Benefits Over Simple Sync

| Feature | Simple Sync | Smart Sync |
|---------|------------|------------|
| Priority-based | ❌ | ✅ |
| Bandwidth-aware | ❌ | ✅ |
| Exponential backoff | ❌ | ✅ |
| Batch optimization | ❌ | ✅ |
| Connection monitoring | ✅ | ✅ |
| Progress tracking | ❌ | ✅ |
| Retry limit | ✅ | ✅ |

## Troubleshooting

### Issue: Items not syncing
**Check:**
1. Connection status: `stats.connectionType`
2. Queue size: `stats.queueSize`
3. Sync in progress: `stats.isSyncing`

### Issue: Too many retries
**Solution:** Adjust `maxRetries` in `SmartSyncService`

### Issue: Slow sync on mobile
**Solution:** Reduce `batchSizeMobile` or `maxBatchSizeBytes`

## Future Enhancements

- [ ] Conflict resolution UI
- [ ] Sync scheduling (off-peak hours)
- [ ] Delta sync (only changed fields)
- [ ] Compression for large payloads
- [ ] Background sync with WorkManager
- [ ] Sync analytics and reporting

## Support

For issues or questions, check:
- `lib/core/utils/logger.dart` - Enable debug logging
- SmartSyncService logs - Tagged with 🔄, ✅, ❌ emojis

---

**Last Updated:** December 2025
**Version:** 1.0.0
