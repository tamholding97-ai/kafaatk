import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:on_hrm/core/constants/app_constants.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';
import 'package:on_hrm/core/tenant/workspace_code.dart';

/// What a scanned QR is allowed to do to this installation.
///
/// The company QR is a physical object: printed, photographed, pinned to a wall,
/// forwarded in chat. Anyone can produce one. So the guarantee that matters is
/// that the WORST a hostile code can do is point the app at a different Kafaat
/// workspace - never at a different server, because that server would receive
/// the employee's password on the very next screen.
void main() {
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    await TenantStore.clearTenant();
  });

  group('parsing what the camera saw', () {
    test('reads the label out of the QR URL we generate', () {
      expect(
        WorkspaceCode.parse('https://${AppConstants.rootDomain}/w/acme'),
        'acme',
      );
    });

    test('accepts a bare label, so manual entry works', () {
      expect(WorkspaceCode.parse('acme'), 'acme');
    });

    test('normalises case and surrounding whitespace', () {
      // A human typing into a phone keyboard gets a capital first letter for
      // free, and scanners occasionally return a trailing newline.
      expect(WorkspaceCode.parse('  ACME  '), 'acme');
      expect(WorkspaceCode.parse('Acme\n'), 'acme');
      expect(
        WorkspaceCode.parse('https://${AppConstants.rootDomain}/w/ACME'),
        'acme',
      );
    });

    test('tolerates a trailing slash', () {
      expect(
        WorkspaceCode.parse('https://${AppConstants.rootDomain}/w/acme/'),
        'acme',
      );
    });

    test('rejects anything that is not a usable label', () {
      for (final value in [
        '',
        '   ',
        'https://${AppConstants.rootDomain}/w/',
        'https://${AppConstants.rootDomain}/',
        'not a code',
        'ACME CORP',
        'bad-id',
        '1acme',
        'a',
        'http://',
        'tel:+441234567890',
      ]) {
        expect(WorkspaceCode.parse(value), isNull, reason: 'accepted "$value"');
      }
    });

    test('a null payload is not a crash', () {
      expect(WorkspaceCode.parse(null), isNull);
    });
  });

  group('a hostile QR cannot redirect the app', () {
    test('a foreign host in the payload is discarded, not honoured', () {
      // The attack this whole design exists to stop: a sticker placed over the
      // real one in a break room, pointing at a server that harvests logins.
      final label = WorkspaceCode.parse('https://evil.example.com/w/acme');

      expect(label, 'acme');
      expect(
        TenantStore.baseUrlFor(label!),
        'https://acme.${AppConstants.rootDomain}/api/v1',
      );
      expect(TenantStore.baseUrlFor(label), isNot(contains('evil')));
    });

    test('a lookalike host is equally powerless', () {
      final label = WorkspaceCode.parse('https://kafaatk.com.evil.net/w/acme');

      expect(
        TenantStore.baseUrlFor(label!),
        'https://acme.${AppConstants.rootDomain}/api/v1',
      );
    });

    test('a host smuggled into the label itself is refused outright', () {
      // If this ever parsed, the label would carry dots into the hostname and
      // `acme.evil.com.kafaatk.com` is not the host anyone intended.
      expect(WorkspaceCode.parse('acme.evil.com'), isNull);
      expect(WorkspaceCode.parse('//evil.com'), isNull);
    });

    test('a traversal payload cannot climb out of the path', () {
      // Uri normalises this to `/etc`, whose last segment is a valid label.
      // Requiring the `/w/` shape is what stops it binding to a workspace
      // called "etc" that nobody ever named.
      expect(
        WorkspaceCode.parse('https://${AppConstants.rootDomain}/w/../../etc'),
        isNull,
      );
    });

    test('a URL that is not one of our codes is refused', () {
      for (final value in [
        'https://${AppConstants.rootDomain}/acme',
        'https://${AppConstants.rootDomain}/x/acme',
        'https://${AppConstants.rootDomain}/w/acme/extra',
        'https://${AppConstants.rootDomain}/w',
      ]) {
        expect(
          WorkspaceCode.parse(value),
          isNull,
          reason: 'accepted "\$value"',
        );
      }
    });

    test('every accepted label produces a URL under the pinned root', () {
      for (final payload in [
        'acme',
        'https://${AppConstants.rootDomain}/w/globex',
        'https://evil.example/w/initech',
        'http://192.168.0.1/w/acme_two',
      ]) {
        final label = WorkspaceCode.parse(payload);
        expect(label, isNotNull, reason: payload);

        final url = TenantStore.baseUrlFor(label!);
        expect(
          url,
          startsWith('https://$label.${AppConstants.rootDomain}'),
          reason: payload,
        );
        expect(url, endsWith('/api/v1'));
      }
    });
  });

  group('binding the installation', () {
    test('a rejected code leaves the app unbound', () async {
      final stored = await TenantStore.setTenant('not a workspace');

      expect(stored, isFalse);
      expect(TenantStore.hasTenant, isFalse);
      expect(TenantStore.apiBaseUrl, isNull);
    });

    test('a rejected code does not disturb an existing binding', () async {
      await TenantStore.setTenant('acme');
      await TenantStore.setTenant('!!!invalid!!!');

      expect(TenantStore.subdomain, 'acme');
      expect(
        TenantStore.apiBaseUrl,
        'https://acme.${AppConstants.rootDomain}/api/v1',
      );
    });

    test('looksValid agrees with parse, so the UI cannot offer a bad code', () {
      for (final value in ['acme', 'https://x/w/acme', 'bad-id', '', 'a']) {
        expect(
          WorkspaceCode.looksValid(value),
          WorkspaceCode.parse(value) != null,
          reason: value,
        );
      }
    });
  });
}
