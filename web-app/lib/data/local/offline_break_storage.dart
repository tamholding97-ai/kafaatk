
import 'package:on_hrm/core/models/offline/offline_break_record.dart';
import 'package:on_hrm/core/platform/kv_blob_store.dart';

import 'package:on_hrm/core/tenant/tenant_store.dart';

class OfflineBreakStorage {
  OfflineBreakStorage({
    this.fileName,
    this.maxHistory = _defaultMaxHistory,
  });

  static const String _defaultFileNamePrefix = 'offline_break_records';

  /// Queue files are namespaced by workspace AND employee.
  ///
  /// This used to be a single fixed filename, so unsynced punches
  /// survived logout and were later flushed under WHOEVER signed in
  /// next - carrying the original employee's GPS, selfie and
  /// timestamps. Scoping the filename makes another session's queue
  /// simply invisible rather than merely unlikely to be read.
  static String _scopedFileName() =>
      '${_defaultFileNamePrefix}_${TenantStore.scopeKey()}.json';
  static const int _defaultMaxHistory = 100;

  /// Override for tests; production resolves per scope at access time.
  final String? fileName;
  final int maxHistory;

  List<OfflineBreakRecord> _cache = <OfflineBreakRecord>[];
  bool _hasLoadedFromDisk = false;

  /// The blob key. On native this is a filename inside the documents
  /// directory; on web it is a key in localStorage. See kv_blob_store.dart.
  String _storageKey() => fileName ?? _scopedFileName();

  Future<List<OfflineBreakRecord>> loadRecords() async {
    if (_hasLoadedFromDisk) {
      return List<OfflineBreakRecord>.unmodifiable(_cache);
    }

    final content = await kvRead(_storageKey());
    if (content != null && content.trim().isNotEmpty) {
      try {
        _cache = OfflineBreakRecord.decodeList(content);
      } catch (_) {
        // If parsing fails, reset the blob to avoid corrupt state.
        _cache = <OfflineBreakRecord>[];
        await kvWrite(_storageKey(), '[]');
      }
    }

    _hasLoadedFromDisk = true;
    return List<OfflineBreakRecord>.unmodifiable(_cache);
  }

  Future<void> saveRecords(List<OfflineBreakRecord> records) async {
    _cache = List<OfflineBreakRecord>.from(records);
    if (_cache.length > maxHistory) {
      _cache = _cache.sublist(_cache.length - maxHistory);
    }

    await _persist();
  }

  /// Writes the cache, shedding already-synced history if storage is full.
  ///
  /// See the equivalent in OfflineAttendanceStorage: a queue that silently
  /// stops accepting entries is the failure mode worth avoiding, so drop
  /// history that already reached the server and retry once.
  Future<void> _persist() async {
    try {
      await kvWrite(_storageKey(), OfflineBreakRecord.encodeList(_cache));
    } catch (_) {
      final unsynced = _cache.where((r) => !r.isSynced).toList();
      final keptHistory = _cache.where((r) => r.isSynced).toList();
      if (keptHistory.length > 10) {
        keptHistory.removeRange(0, keptHistory.length - 10);
      }
      _cache = [...keptHistory, ...unsynced];
      await kvWrite(_storageKey(), OfflineBreakRecord.encodeList(_cache));
    }
  }

  Future<void> addRecord(OfflineBreakRecord record) async {
    final records = await loadRecords();
    final updated = List<OfflineBreakRecord>.from(records)..add(record);
    await saveRecords(updated);
  }

  Future<void> upsertRecord(OfflineBreakRecord record) async {
    final records = await loadRecords();
    final updated = List<OfflineBreakRecord>.from(records);
    final index = updated.indexWhere((existing) => existing.id == record.id);
    if (index >= 0) {
      updated[index] = record;
    } else {
      updated.add(record);
    }

    await saveRecords(updated);
  }

  Future<void> removeRecord(String id) async {
    final records = await loadRecords();
    final updated = records.where((record) => record.id != id).toList();
    await saveRecords(updated);
  }

  Future<void> clearSyncedHistory({int keepLast = 10}) async {
    final records = await loadRecords();
    final pending = records.where((record) => record.isPending).toList();
    final synced = records.where((record) => !record.isPending).toList();

    synced.sort((a, b) {
      final aTime = a.syncedAt ?? a.createdAt;
      final bTime = b.syncedAt ?? b.createdAt;
      return aTime.compareTo(bTime);
    });
    final trimmedSynced =
        synced.length <= keepLast
            ? synced
            : synced.sublist(synced.length - keepLast);

    final updated = <OfflineBreakRecord>[...pending, ...trimmedSynced];
    await saveRecords(updated);
  }
}
