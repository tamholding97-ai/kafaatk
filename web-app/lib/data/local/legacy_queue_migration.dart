import 'dart:io';

import 'package:flutter/foundation.dart' show debugPrint, kIsWeb;
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

/// Deals with offline queue files written before queues were scoped per
/// workspace and employee.
///
/// Old installs have `offline_attendance_records.json` and
/// `offline_break_records.json` at fixed names, holding punches whose owner is
/// unknown - the records carried no identity at all.
///
/// They are QUARANTINED, never adopted.
///
/// Adopting them would mean guessing that whoever installs the update is the
/// person who queued them, which is precisely the assumption that caused the
/// original leak: on a shared device those punches may belong to a colleague,
/// and after tenant switching exists, to someone at another company. An
/// attendance record carries legal and payroll weight, so the safe failure is
/// "this punch is not submitted" rather than "this punch is submitted as the
/// wrong person".
///
/// The file is renamed rather than deleted, so a genuinely stranded punch can
/// still be recovered by support and re-entered deliberately.
class LegacyQueueMigration {
  LegacyQueueMigration._();

  static const List<String> legacyFileNames = <String>[
    'offline_attendance_records.json',
    'offline_break_records.json',
  ];

  /// Suffix marking a file as parked for human inspection.
  static const String quarantineSuffix = '.quarantined';

  /// Moves any legacy queue file aside. Safe to call on every startup: once
  /// moved, there is nothing left to match.
  ///
  /// Returns the quarantined paths, for logging or a support screen.
  static Future<List<String>> quarantine() async {
    final quarantined = <String>[];

    // Nothing to migrate: web never had these mobile-only legacy files in the
    // first place, and path_provider/dart:io have no web implementation.
    if (kIsWeb) return quarantined;

    final Directory directory;
    try {
      directory = await getApplicationDocumentsDirectory();
    } catch (e) {
      // Never let a storage problem block app startup - the worst case is that
      // the legacy file stays where it is, unreadable by the scoped loader.
      debugPrint('⚠️ LegacyQueueMigration: cannot read documents dir: $e');
      return quarantined;
    }

    for (final name in legacyFileNames) {
      final file = File(p.join(directory.path, name));

      if (!await file.exists()) continue;

      try {
        // Timestamped so repeated upgrades cannot overwrite an earlier
        // quarantine - each one is evidence.
        final stamp = DateTime.now().millisecondsSinceEpoch;
        final target = p.join(directory.path, '$name$quarantineSuffix.$stamp');

        await file.rename(target);
        quarantined.add(target);

        debugPrint(
          '⚠️ LegacyQueueMigration: quarantined $name - it holds punches with '
          'no recorded owner and will NOT be synced.',
        );
      } catch (e) {
        debugPrint('⚠️ LegacyQueueMigration: could not quarantine $name: $e');
      }
    }

    return quarantined;
  }

  /// Whether any quarantined file is present, so support can be prompted.
  static Future<bool> hasQuarantinedFiles() async {
    if (kIsWeb) return false;

    try {
      final directory = await getApplicationDocumentsDirectory();

      return directory
          .listSync()
          .whereType<File>()
          .any((f) => p.basename(f.path).contains(quarantineSuffix));
    } catch (_) {
      return false;
    }
  }
}
