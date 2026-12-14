/// Clean URLs on web (`/home`), hash URLs nowhere else.
///
/// `usePathUrlStrategy()` lives in flutter_web_plugins and must not be called
/// off the web, hence the conditional import - the same pattern as
/// core/platform/.
///
/// This requires the server to serve index.html for unknown paths. The SPA's
/// nginx config already does (`try_files $uri $uri/ /index.html`).
library;

export 'url_strategy_native.dart'
    if (dart.library.js_interop) 'url_strategy_web.dart';
