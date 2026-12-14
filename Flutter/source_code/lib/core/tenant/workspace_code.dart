import 'package:on_hrm/core/constants/app_constants.dart';
import 'package:on_hrm/core/tenant/tenant_store.dart';

/// Turns whatever a camera or a keyboard produced into a workspace label.
///
/// SECURITY: this deliberately extracts a LABEL and throws the rest away.
///
/// The QR carries `https://kafaatk.com/w/acme` so that scanning it with the
/// phone's own camera lands on a page that explains itself. But the host in
/// that payload is never used: [TenantStore.baseUrlFor] rebuilds the URL from
/// [AppConstants.rootDomain], which is compiled into the binary. So a forged
/// sticker reading `https://evil.example/w/acme` yields the label `acme` and
/// still resolves to `https://acme.kafaatk.com/api/v1` - it cannot point the
/// app, or the password the employee is about to type, anywhere else.
///
/// Accepting a bare `acme` as well is what makes manual entry work on a device
/// whose camera is broken or denied.
class WorkspaceCode {
  const WorkspaceCode._();

  /// Extracts a valid workspace label, or null if there isn't one.
  static String? parse(String? raw) {
    if (raw == null) return null;

    var value = raw.trim();
    if (value.isEmpty) return null;

    /*
     * A scanned URL must have the exact shape our codes are generated with:
     * `<anything>/w/<label>`. Only the label is taken; the scheme, host, port
     * and query are discarded without being consulted.
     *
     * Insisting on the `/w/` segment rather than just taking the last path
     * component is what stops a near-miss from binding the app to something
     * nobody named. `https://kafaatk.com/w/../../etc` normalises to `/etc`,
     * whose last segment `etc` is a perfectly valid label - so a loose parse
     * would silently connect to a workspace called "etc".
     */
    if (value.contains('/')) {
      final uri = Uri.tryParse(value);
      if (uri == null) return null;

      final segments = uri.pathSegments.where((s) => s.isNotEmpty).toList();
      if (segments.length != 2 || segments.first != 'w') return null;

      value = segments.last;
    }

    value = value.toLowerCase();

    return TenantStore.isValidSubdomain(value) ? value : null;
  }

  /// Whether a string could be a workspace code, for enabling a submit button.
  static bool looksValid(String? raw) => parse(raw) != null;
}
