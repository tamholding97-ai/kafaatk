class AppConstants {
  static const String appName = 'Kafaat';

  /// The PINNED root domain. Every workspace is a subdomain of this.
  ///
  /// This is the security anchor for the QR flow: a company QR carries only a
  /// subdomain label ("acme"), and the app builds `https://acme.<rootDomain>`
  /// itself. Because the host is never taken from the scanned payload, a
  /// forged or tampered QR cannot redirect the app - or the user's password -
  /// to an attacker-controlled server.
  ///
  /// Changing this points the whole app at a different deployment.
  static const String rootDomain = 'kafaatk.com';

  /// Fallback base URL, used only before a workspace is bound.
  ///
  /// The real base URL is per-tenant and comes from TenantStore.apiBaseUrl.
  /// This used to be the single hardcoded backend for the whole app, which is
  /// why one build could only ever serve one customer.
  static const String apiBaseUrl = 'https://$rootDomain/api/v1';

  static const String bearerToken = "Bearer";
  static const String defaultLanguage = 'en';
}
