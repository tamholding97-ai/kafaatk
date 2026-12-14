# 07 — Mobile app and web SPA

## ⚠️ There are two Flutter trees and they have diverged

| Tree | Ships to | Dart files |
| --- | --- | --- |
| `Flutter/source_code/` | **Google Play / App Store** (the mobile app) | 217 |
| `web-app/` | **`app.kafaatk.com`** (the Flutter Web SPA) | 245 |

Both declare `name: on_hrm`, **version `1.0.2+4`**, applicationId
**`com.sayndtech.kafaatk`**, and both are signed by the **same** keystore
(`android/keys/kafaatk-upload-key.jks` — identical file in both trees, md5
`7641424c…`).

`web-app/` began as a copy of the mobile tree and gained a web layer:
`lib/core/platform/` (conditional-import shims for `dart:io`-only APIs),
`lib/core/responsive/`, `lib/core/router/` (go_router). 58 files differ between
the trees.

> **The hazard:** `web-app/` still carries a complete, buildable Android
> configuration. `flutter build appbundle` in either directory produces a
> signed `com.sayndtech.kafaatk` v4 bundle, and **they are not the same app**.
> Both were built within nine minutes of each other on 2026-09-07 and both
> `.aab` files are still on disk. Google Play will reject the second as a
> duplicate `versionCode`, which is the only thing that would tell you.
>
> **Build the mobile release from `Flutter/source_code/` only.** Treat
> `web-app/`'s Android config as dead weight. Consolidating the two trees, or
> deleting `web-app/android/`, is worthwhile cleanup — see
> [09](09-known-issues-and-traps.md).

## How a client finds its workspace

The API is **per-tenant**: `https://<label>.kafaatk.com/api/v1/...`. So the
client must learn its workspace label before it can authenticate.

`AppConstants.rootDomain = 'kafaatk.com'` and `apiBaseUrl` is only a fallback —
the real base URL comes from `TenantStore.apiBaseUrl` once a workspace is
chosen. See `lib/core/constants/app_constants.dart`.

The workspace is selected by entering the label or scanning a company QR code.
**The QR carries only the label, never a URL or a token.** That is deliberate:
a forged QR can send someone to the wrong *workspace*, where their credentials
simply will not work — it cannot redirect them to an attacker's server to
harvest a password.

## Attendance integrity

Punches must survive a hostile device and no network. Three services cooperate
(mobile tree; the web build stubs the device-specific parts through
`lib/core/platform/`):

- **`TrustedTimeService`** — NTP-synced UTC anchored to device uptime via
  `MethodChannel com.sayndtech.kafaatk/clock` → `SystemClock.elapsedRealtime()`.
  Changing the system clock offline cannot shift a timestamp.
- **`gps_spoofing_detection_service.dart`** — mock-location and known
  fake-GPS-app detection via `MethodChannel com.sayndtech.kafaatk/gps_detection`
  (see `MainActivity.kt`).
- **`AttendanceTimestampHelper`** — builds the payload: trusted local time plus
  `utcDate`/`utcTime` and the stored timezone/offset.

> The server does **not** trust these values. `LogAttendance::resolveClientTimestamp()`
> bounds a client-supplied timestamp asymmetrically — up to 24 h back, 5 minutes
> forward — configurable in `config/attendance.php`. Client-side integrity is
> defence in depth, not the control.

Offline punches queue in `lib/data/local/offline_attendance_storage.dart`, then
`OfflineModeProvider` → `OfflineSyncCoordinator` → `SmartSyncService`
(priority queue, WiFi batch 10 / mobile batch 3, 1 MB cap, 5 retries with
exponential backoff, auto-sync on reconnect). `SMART_SYNC_README.md` documents
the intended integration; `smart_sync_integration_example.dart` is
illustrative and **not wired in**.

## Building the mobile release

```bash
cd Flutter/source_code
flutter clean
flutter pub get
flutter analyze
flutter build appbundle --release      # android/key.properties + android/keys/*.jks
flutter build ipa
```

`android/key.properties` points at the keystore and holds its passwords. It is
**not** in git and must be transferred out of band — see
[08](08-access-and-credentials.md).

> **Losing `kafaatk-upload-key.jks` ends the ability to update the app** unless
> Play App Signing key reset is available. Back it up offline, in two places,
> before anything else in this handover.

Bump `version:` in `pubspec.yaml` for every upload — Play rejects a repeated
`versionCode`.

## Building and deploying the SPA

`deploy/kafaat-spa/deploy.sh` builds locally and ships the bundle:

```bash
cd web-app
flutter analyze && flutter test
flutter build web --release --base-href / --no-web-resources-cdn --no-source-maps
```

The script stamps the commit SHA into the bundle so a deployed artifact can be
traced back — the build is not reproducible from the VPS alone, and that is the
mitigation.

Served by an nginx container at `/srv/kafaat-spa` (`deploy/kafaat-spa/`:
`Dockerfile`, `nginx.conf`, `docker-compose.yml`). Its Traefik router has
**priority 3000**, above the HRM router, so `app.kafaatk.com` is never
swallowed — see [03](03-subdomains-routing-tls.md).

### Web-specific constraints

- `lib/core/platform/` holds six conditional-import shims
  (`platform_flags`, `picked_file_upload`, `local_image`, `kv_blob_store`,
  `trusted_clock_source`, `camera_capture`). Anything touching `dart:io`,
  platform channels or the camera goes through one of these, with a native and
  a web implementation.
- CORS is pinned to `https://app.kafaatk.com` in
  [config/cors.php](../../Web/source_code/config/cors.php), with
  `supports_credentials: false` — the SPA uses bearer tokens, not cookies.
- `/files/{path}` accepts `auth:web,sanctum`. It used to be `auth` only, which
  302'd every image request from the SPA.

## Localisation

easy_localization over `assets/translations/{en,ar,es,hi,zh}.json`, ~405 keys.
**A new key must be added to all five files** or the missing locale falls back
silently. `isRTL()` covers Arabic layout.

Theming, spacing and colours are centralised in `core/constants/`
(`app_themes.dart`, `app_colors.dart`, `app_spacing.dart`,
`app_text_styles.dart`). Prefer those over literals.

## Firebase

Project `kafaat-hrm`. Apps registered per package id for push notifications.
Config files (`google-services.json`, `GoogleService-Info.plist`) live in the
platform directories. If you change the applicationId, you must register a new
app in Firebase and replace those files, or push stops working silently.

## Tests

`web-app/` has a test suite that CI runs on both the VM and headless Chrome.
`Flutter/source_code/` has **no `test/` directory** — `flutter test` there has
nothing to run. Adding one is worthwhile, and the web tree's tests are a
starting point.
