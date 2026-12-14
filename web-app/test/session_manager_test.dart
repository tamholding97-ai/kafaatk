import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:on_hrm/core/services/session_manager.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';

/// Logout used to remove four of the eighteen persisted keys, from four
/// separate places that had already drifted apart. These tests pin the
/// boundary so they cannot drift again.
void main() {
  /// Every key the app persists, seeded so a partial clear is visible.
  Map<String, Object> fullyPopulatedPrefs() => <String, Object>{
        // user-scoped
        'keyAuthToken': 'token-abc',
        'keyUserAvatar': 'https://example.test/a.png',
        'keyUserName': 'Alice',
        'keyUserEmail': 'alice@acme.test',
        'keyUserTimeZone': 'Asia/Riyadh',
        'keyUserTimeZoneOffsetMinutes': 180,
        'keyHasSeenCheckInTooltip': 'true',
        'break_reminders_enabled': true,
        'check_in_reminder_enabled': true,
        'check_out_reminder_enabled': true,
        'break_start_time': '2026-07-31T08:00:00',
        'notified_15min': true,
        'notified_30min': true,
        'notified_60min': true,
        'needs_notification_reschedule': true,
        // device-scoped
        'app_locale': 'ar',
        'app_theme_mode': 'dark',
        'trusted_time_anchor': '12345',
        'tenant_subdomain': 'acme',
        'tenant_user_id': 11,
      };

  setUp(() async {
    SharedPreferences.setMockInitialValues(fullyPopulatedPrefs());
    await TenantStore.load();
  });

  group('endSession', () {
    test('clears every user-scoped key, not just the token', () async {
      await SessionManager.endSession();
      final prefs = await SharedPreferences.getInstance();

      for (final key in [
        'keyAuthToken',
        'keyUserAvatar',
        'keyUserName',
        'keyUserEmail',
        'keyUserTimeZone',
        'keyUserTimeZoneOffsetMinutes',
        'break_reminders_enabled',
        'check_in_reminder_enabled',
        'check_out_reminder_enabled',
      ]) {
        expect(prefs.get(key), isNull, reason: '$key survived logout');
      }
    });

    test('clears the timezone that used to mis-stamp the next person', () async {
      await SessionManager.endSession();
      final prefs = await SharedPreferences.getInstance();

      expect(prefs.get('keyUserTimeZone'), isNull);
      expect(prefs.get('keyUserTimeZoneOffsetMinutes'), isNull);
    });

    test('clears an in-flight break timer', () async {
      // Left behind, these fire "time to check out" at the NEXT person.
      await SessionManager.endSession();
      final prefs = await SharedPreferences.getInstance();

      for (final key in [
        'break_start_time',
        'notified_15min',
        'notified_30min',
        'notified_60min',
        'needs_notification_reschedule',
      ]) {
        expect(prefs.get(key), isNull, reason: '$key survived logout');
      }
    });

    test('preserves device preferences', () async {
      // Wiping language and theme on logout would be hostile, and dropping the
      // trusted-time anchor forces an NTP resync before the next punch.
      await SessionManager.endSession();
      final prefs = await SharedPreferences.getInstance();

      expect(prefs.getString('app_locale'), equals('ar'));
      expect(prefs.getString('app_theme_mode'), equals('dark'));
      expect(prefs.getString('trusted_time_anchor'), equals('12345'));
    });

    test('keeps the workspace but forgets the employee', () async {
      await SessionManager.endSession();

      expect(TenantStore.hasTenant, isTrue,
          reason: 'the next employee should not have to rescan the QR');
      expect(TenantStore.userId, isNull);
    });

    test('the freed queue scope no longer matches the old session', () async {
      final before = TenantStore.scopeKey();

      await SessionManager.endSession();

      expect(TenantStore.scopeKey(), isNot(equals(before)));
    });
  });

  group('switchWorkspace', () {
    test('unbinds the workspace as well as the session', () async {
      await SessionManager.switchWorkspace();
      final prefs = await SharedPreferences.getInstance();

      expect(TenantStore.hasTenant, isFalse);
      expect(TenantStore.userId, isNull);
      expect(prefs.get('tenant_subdomain'), isNull);
      expect(prefs.get('keyAuthToken'), isNull);
    });

    test('still preserves device preferences', () async {
      await SessionManager.switchWorkspace();
      final prefs = await SharedPreferences.getInstance();

      expect(prefs.getString('app_locale'), equals('ar'));
      expect(prefs.getString('app_theme_mode'), equals('dark'));
    });
  });

  group('hasActiveSession', () {
    test('true only with BOTH a workspace and a token', () async {
      expect(await SessionManager.hasActiveSession(), isTrue);
    });

    test('false after logout', () async {
      await SessionManager.endSession();

      expect(await SessionManager.hasActiveSession(), isFalse);
    });

    test('false when a token exists but no workspace is bound', () async {
      // Nowhere to authenticate against - this is what the splash gate must
      // not mistake for a usable session.
      SharedPreferences.setMockInitialValues({'keyAuthToken': 'orphan'});
      await TenantStore.load();

      expect(await SessionManager.hasActiveSession(), isFalse);
    });

    test('false when a workspace is bound but nobody is signed in', () async {
      SharedPreferences.setMockInitialValues({'tenant_subdomain': 'acme'});
      await TenantStore.load();

      expect(await SessionManager.hasActiveSession(), isFalse);
    });
  });
}
