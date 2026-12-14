import 'dart:io';

import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

import 'package:on_hrm/core/tenant/tenant_store.dart';

class OfflineAttendanceStorage {
  OfflineAttendanceStorage({
    this.fileName,
    this.maxHistory = _defaultMaxHistory,
  });

  static const String _defaultFileNamePrefix = 'offline_attendance_records';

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

  List<OfflineAttendanceRecord> _cache = <OfflineAttendanceRecord>[];
  bool _hasLoadedFromDisk = false;

  Future<File> _getStorageFile() async {
    final directory = await getApplicationDocumentsDirectory();
    final path = p.join(directory.path, fileName ?? _scopedFileName());
    return File(path);
  }

  Future<List<OfflineAttendanceRecord>> loadRecords() async {
    if (_hasLoadedFromDisk) {
      return List<OfflineAttendanceRecord>.unmodifiable(_cache);
    }

    final file = await _getStorageFile();
    if (await file.exists()) {
      final content = await file.readAsString();
      if (content.trim().isNotEmpty) {
        try {
          _cache = OfflineAttendanceRecord.decodeList(content);
        } catch (_) {
          // If parsing fails, reset the file to avoid corrupt state.
          _cache = <OfflineAttendanceRecord>[];
          await file.writeAsString('[]');
        }
      }
    }

    _hasLoadedFromDisk = true;
    return List<OfflineAttendanceRecord>.unmodifiable(_cache);
  }

  Future<void> saveRecords(List<OfflineAttendanceRecord> records) async {
    _cache = List<OfflineAttendanceRecord>.from(records);
    if (_cache.length > maxHistory) {
      _cache = _cache.sublist(_cache.length - maxHistory);
    }

    final file = await _getStorageFile();
    await file.writeAsString(OfflineAttendanceRecord.encodeList(_cache));
  }

  Future<void> addRecord(OfflineAttendanceRecord record) async {
    final records = await loadRecords();
    final updated = List<OfflineAttendanceRecord>.from(records)..add(record);
    await saveRecords(updated);
  }

  Future<void> upsertRecord(OfflineAttendanceRecord record) async {
    final records = await loadRecords();
    final updated = List<OfflineAttendanceRecord>.from(records);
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

    final updated = <OfflineAttendanceRecord>[...pending, ...trimmedSynced];
    await saveRecords(updated);
  }
}
