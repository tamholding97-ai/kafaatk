# Kafaat HRM — Flutter client

Employee-facing client for the Kafaat HRM / attendance system: punch in and out,
breaks, leave requests, attendance reports, employee directory, notifications
and chat.

One codebase, three targets — Android, iOS and **web**. The web target is
served at `https://app.kafaatk.com`.

## Multi-tenant by design

There is one published build for every customer. The API host is derived at
runtime from the workspace the installation is bound to:

```
https://<workspace>.kafaatk.com/api/v1
```

The workspace is chosen once, at the gate, from a QR code or a typed code, and
persisted (`TenantStore`). The code carries only a **label** (`acme`) — never a
full URL — and the host is rebuilt against the root domain compiled into
`AppConstants.rootDomain`. That is deliberate: a forged or tampered QR cannot
point the app, and the employee's password, at an attacker-controlled server.

`ApiConfig` freezes `baseUrl` into Dio's `BaseOptions`, so any workspace change
must call `ApiConfig.resetDio()`.

## Build

```bash
flutter pub get
flutter analyze
flutter test

# Android
flutter build apk --release          # signing via android/key.properties

# iOS
flutter build ipa

# Web — the flags matter, see below
flutter build web --release --base-href / --no-web-resources-cdn --no-source-maps
```

`--no-web-resources-cdn` self-hosts CanvasKit instead of fetching it from
`gstatic.com`. This product handles attendance and payroll; first paint should
not depend on a third-party CDN.

Output is `build/web/` — a static bundle, no Node runtime. Serve it with a SPA
fallback to `/index.html`.

## Web-specific notes

Platform differences are isolated in `lib/core/platform/`, each as a
conditional import (`*_native.dart` / `*_web.dart`) rather than a `kIsWeb`
branch at the call site:

| Shim | Why |
| --- | --- |
| `local_image` | `Image.file` needs a filesystem; on web a picked file is a `blob:` URL |
| `picked_file_upload` | `MultipartFile.fromFile` throws on web, and a blob URL has no extension for the server to validate |
| `kv_blob_store` | the offline queues are files natively, `localStorage` on web |
| `trusted_clock_source` | NTP is UDP and impossible in a browser; the server's clock stands in |
| `platform_flags` | `Platform.isAndroid` throws on web; `defaultTargetPlatform` does not |

Known gaps on web, deliberate and documented in code:

- **Push notifications and reminders do not work.** No Firebase web app is
  registered, and neither `flutter_local_notifications` nor `workmanager` has
  a web implementation.
- **No deep links, and the Back button is unreliable.** Navigation is
  imperative (`flutter_quick_nav`) with no URL router.
- **Queued selfies are not supported on web.** See
  `TODO(web-selfie-queue)` — it needs IndexedDB and byte storage, because a
  blob URL dies with the document.
- **Desktop browsers cannot force a camera.** `<input capture>` is ignored
  there, so an `ImageSource.camera` pick is an ordinary file chooser.

## Localisation

`easy_localization` over `assets/translations/{en,ar,es,hi,zh}.json`. A new key
must be added to **all five** files. `ar` is RTL and the engine handles the
layout; do not set `dir` from HTML.
