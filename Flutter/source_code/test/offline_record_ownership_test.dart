import 'package:flutter_test/flutter_test.dart';

import 'package:on_hrm/core/models/offline/offline_attendance_record.dart';

/// The cross-identity leak, pinned down.
///
/// A queued punch used to carry no identity at all: the server inferred the
/// employee from whichever bearer token was on disk when the punch was finally
/// flushed. On a shared device that meant one employee's GPS, selfie and
/// timestamps could be posted as somebody else - and after tenant switching
/// became possible, as somebody at another company.
void main() {
  OfflineAttendanceRecord record({String? tenant, int? userId}) {
    return OfflineAttendanceRecord(
      id: 'rec-1',
      action: OfflineAttendanceAction.checkIn,
      createdAt: DateTime(2026, 7, 31, 8, 30),
      latitude: 24.7136,
      longitude: 46.6753,
      ownerTenant: tenant,
      ownerUserId: userId,
    );
  }

  group('ownership', () {
    test('a record belongs to the session that queued it', () {
      expect(record(tenant: 'acme', userId: 7).isOwnedBy('acme', 7), isTrue);
    });

    test('another employee in the same workspace cannot claim it', () {
      expect(record(tenant: 'acme', userId: 7).isOwnedBy('acme', 8), isFalse);
    });

    test('the same employee id at another workspace cannot claim it', () {
      // Tenant databases each number users from 1, so id collisions across
      // companies are the norm, not an edge case.
      expect(record(tenant: 'acme', userId: 7).isOwnedBy('globex', 7), isFalse);
    });

    test('a record with no owner belongs to nobody', () {
      // Written before ownership tracking. Treated as unattributable and never
      // synced - silently adopting it would recreate the original bug.
      final legacy = record();

      expect(legacy.isOwnedBy('acme', 7), isFalse);
      expect(legacy.isOwnedBy(null, null), isFalse);
    });

    test('an unauthenticated session cannot claim an owned record', () {
      expect(record(tenant: 'acme', userId: 7).isOwnedBy(null, null), isFalse);
      expect(record(tenant: 'acme', userId: 7).isOwnedBy('acme', null), isFalse);
    });
  });

  group('persistence', () {
    test('ownership survives a JSON round trip', () {
      final original = record(tenant: 'acme', userId: 7);

      final restored = OfflineAttendanceRecord.fromJson(original.toJson());

      expect(restored.ownerTenant, equals('acme'));
      expect(restored.ownerUserId, equals(7));
      expect(restored.isOwnedBy('acme', 7), isTrue);
    });

    test('a legacy record on disk deserialises with no owner', () {
      final legacyJson = {
        'id': 'old-1',
        'action': 'check_in',
        'createdAt': DateTime(2026, 1, 1).toIso8601String(),
        'latitude': 1.0,
        'longitude': 2.0,
        'isSynced': false,
      };

      final restored = OfflineAttendanceRecord.fromJson(legacyJson);

      expect(restored.ownerTenant, isNull);
      expect(restored.isOwnedBy('acme', 7), isFalse);
    });

    test('marking a record synced does not erase or reassign its owner', () {
      // copyWith is used on the sync path; if it dropped ownership, the second
      // sync attempt would treat the record as unattributable - or worse, a
      // later session could claim it.
      final synced = record(tenant: 'acme', userId: 7)
          .copyWith(isSynced: true, syncedAt: DateTime(2026, 7, 31, 9));

      expect(synced.ownerTenant, equals('acme'));
      expect(synced.ownerUserId, equals(7));
      expect(synced.isOwnedBy('acme', 7), isTrue);
      expect(synced.isOwnedBy('globex', 7), isFalse);
    });
  });

  group('the original leak scenario', () {
    test('Alice queues offline, Bob signs in, Bob cannot flush her punch', () {
      final alicePunch = record(tenant: 'acme', userId: 11);

      // Bob is a different employee on the same device.
      const bobTenant = 'acme';
      const bobUserId = 12;

      expect(alicePunch.isOwnedBy(bobTenant, bobUserId), isFalse,
          reason: "Bob must not be able to sync Alice's punch");
    });

    test('and neither can an employee at another company', () {
      final alicePunch = record(tenant: 'acme', userId: 11);

      expect(alicePunch.isOwnedBy('globex', 11), isFalse);
    });
  });
}
