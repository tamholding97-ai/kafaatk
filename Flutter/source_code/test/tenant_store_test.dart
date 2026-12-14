import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:on_hrm/core/constants/app_constants.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';

/// Guards the workspace-binding rules that the QR flow depends on.
///
/// The app previously had a single compile-time base URL and no tenant concept
/// at all, so these are the first tests in the project.
void main() {
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    await TenantStore.clearTenant();
  });

  group('subdomain validation', () {
    test('accepts ordinary workspace names', () {
      for (final value in ['acme', 'globex', 'acme_industrial', 'company123', 'a1']) {
        expect(TenantStore.isValidSubdomain(value), isTrue, reason: value);
      }
    });

    test('rejects anything unsafe to place in a hostname', () {
      for (final value in [
        'ACME', // uppercase - must be normalised by the caller, not accepted
        'bad-id', // hyphen
        '1acme', // leading digit
        'a', // too short
        '', // empty
        'acme evil', // space
        'acme.evil.com', // a full host smuggled in
        'acme/../evil', // traversal
        '../../etc', //
        'xn--80ak6aa92e', // punycode / homograph
      ]) {
        expect(TenantStore.isValidSubdomain(value), isFalse, reason: value);
      }
    });

    test('rejects a subdomain longer than the server allows', () {
      expect(TenantStore.isValidSubdomain('a' * 41), isFalse);
      expect(TenantStore.isValidSubdomain('a' * 40), isTrue);
    });
  });

  group('base URL construction', () {
    test('is built from the PINNED root domain, never from input', () {
      expect(
        TenantStore.baseUrlFor('acme'),
        equals('https://acme.${AppConstants.rootDomain}/api/v1'),
      );
    });

    test('always https', () {
      expect(TenantStore.baseUrlFor('acme'), startsWith('https://'));
    });

    test('a hostile payload can never redirect the app', () async {
      // The attack this defends against: a forged QR pointing the app - and
      // the password typed into it - at an attacker-controlled server.
      for (final hostile in [
        'evil.com',
        'acme.evil.com',
        'https://evil.com',
        'acme@evil.com',
      ]) {
        final accepted = await TenantStore.setTenant(hostile);
        expect(accepted, isFalse, reason: hostile);
        expect(TenantStore.hasTenant, isFalse);
        expect(TenantStore.apiBaseUrl, isNull);
      }
    });
  });

  group('binding a workspace', () {
    test('stores and exposes the base URL', () async {
      expect(await TenantStore.setTenant('acme'), isTrue);

      expect(TenantStore.hasTenant, isTrue);
      expect(TenantStore.subdomain, equals('acme'));
      expect(
        TenantStore.apiBaseUrl,
        equals('https://acme.${AppConstants.rootDomain}/api/v1'),
      );
    });

    test('normalises case and surrounding whitespace', () async {
      expect(await TenantStore.setTenant('  ACME  '), isTrue);
      expect(TenantStore.subdomain, equals('acme'));
    });

    test('survives a reload', () async {
      await TenantStore.setTenant('acme');
      await TenantStore.setUserId(7);

      await TenantStore.load();

      expect(TenantStore.subdomain, equals('acme'));
      expect(TenantStore.userId, equals(7));
    });

    test('discards a stored value that is no longer acceptable', () async {
      // e.g. prefs edited on a rooted device, or a rule tightened by an update.
      SharedPreferences.setMockInitialValues({'tenant_subdomain': 'evil.com'});

      await TenantStore.load();

      expect(TenantStore.hasTenant, isFalse);
      expect(TenantStore.apiBaseUrl, isNull);
    });
  });

  group('scope key drives on-device isolation', () {
    test('differs by workspace', () async {
      await TenantStore.setTenant('acme');
      await TenantStore.setUserId(1);
      final acme = TenantStore.scopeKey();

      await TenantStore.setTenant('globex');
      await TenantStore.setUserId(1);

      // Same employee id in both workspaces must NOT share a queue file -
      // tenant databases each number users from 1.
      expect(TenantStore.scopeKey(), isNot(equals(acme)));
    });

    test('differs by employee within one workspace', () async {
      await TenantStore.setTenant('acme');
      await TenantStore.setUserId(1);
      final first = TenantStore.scopeKey();

      await TenantStore.setUserId(2);

      expect(TenantStore.scopeKey(), isNot(equals(first)));
    });

    test('logging out does not hand the queue to the next person', () async {
      await TenantStore.setTenant('acme');
      await TenantStore.setUserId(1);
      final signedIn = TenantStore.scopeKey();

      await TenantStore.clearUser();

      expect(TenantStore.scopeKey(), isNot(equals(signedIn)));
      // The workspace binding is kept - the next employee at this device
      // should not have to rescan the company QR.
      expect(TenantStore.hasTenant, isTrue);
    });

    test('switching company unbinds everything', () async {
      await TenantStore.setTenant('acme');
      await TenantStore.setUserId(1);

      await TenantStore.clearTenant();

      expect(TenantStore.hasTenant, isFalse);
      expect(TenantStore.userId, isNull);
      expect(TenantStore.apiBaseUrl, isNull);
    });
  });
}
