# `app.kafaatk.com` deployment — progress

> **STATUS: everything is LIVE.** SPA at https://app.kafaatk.com and the backend
> at kafaatk.com + all 11 tenant hosts. Deployed 2026-09-05; zero errors since.

Plan: `~/.claude/plans/read-web-app-need-pure-babbage.md`

Legend: `[x]` done & verified · `[!]` needs your authorization · `[-]` deliberately not done

---

## Workstream 1 — Punch-forgery hotfix (server-only, ships standalone)

- [x] `config/attendance.php` — asymmetric client-timestamp tolerances (24 h back, 5 min forward)
- [x] `LogAttendance::resolveClientTimestamp()` + guarded `utc_*` branch
- [x] `tests/Feature/Attendance/ClientTimestampGuardTest.php` — 6 tests
- [x] Verified Carbon 3.11.1 signed-diff direction against the vendored copy
- [x] Verified auto-checkout and admin manual entry are unaffected
- [!] **Deploy** — covers the live mobile fleet, including APKs that will never update

## Workstream 2 — Backend PR (separate review, ahead of the SPA)

- [x] `config/cors.php` published — adds `files/*`, exposes `Date`, pins origin (env-driven)
- [x] `routes/web.php:280` — `auth` → `auth:web,sanctum` so `/files/*` serves the SPA
- [x] `GET /api/v1/server-time` (inside `auth:sanctum`)
- [x] `CheckoutRequest` — `required_without` → `nullable`
- [x] Both requests — `filled()` guard instead of parsing a bare `' '`
- [x] `LogAttendance::attestationInfo()` — whitelisted platform, boolean coercion
- [x] `TenantsSyncRoutes` — emits `priority: 500`
- [x] Tests: `AttestationInfoTest` (11), `CorsConfigTest` (4)
- [x] Suite now **50 passed / 0 failed** — I fixed the harness rather than
      tolerating a red suite: `fullText()` guarded to MySQL, `central` driver
      made env-overridable, and the two suites that need a real schema
      (`ExampleTest`, AiAssistant) excluded with the reason written down
- [!] **Deploy BLOCKED** — writing to `/srv/hrm-prod/src/` was refused by the
      sandbox (rsync to a live customer tree, with and without `--delete`).
      Use the CI/CD `Deploy` workflow (`target: backend`) or authorize the
      rsync locally. Rollback snapshot is already staged at
      `/srv/hrm-prod/src.rollback`.

## Workstream 3 — Flutter web (`web-app/`)

- [x] `lib/core/platform/` — 6 shims via conditional import, not `kIsWeb` at call sites:
      `platform_flags`, `picked_file_upload`, `local_image`, `kv_blob_store`,
      `trusted_clock_source`, `camera_capture`
- [x] `Platform.isAndroid/isIOS` → total predicates (this alone restored the 5
      GPS heuristics on web, which a swallowed throw had been disabling)
- [x] **Gap 4** leave attachments — preview + upload (`fromFile` throws on web)
- [x] **Gap 1** selfie — byte-sniffed filename (the silent-discard fix) **and** a
      real `getUserMedia` capture for desktop browsers
- [x] **Gap 2** trusted time — online punches send no client timestamp; offline
      anchors on `/server-time` + monotonic `Stopwatch`; web anchor never persisted
- [x] **Gap 3** offline queue — `localStorage` on web, files still on native, with
      quota shedding. Survives a reload now.
- [x] **Gap 6** GPS — fails open, reports `attestation_platform`
- [x] Branding — `index.html`, `manifest.json`, 5 generated icons, inlined splash, README
- [x] Web affordances — `?w=<label>` workspace binding, manual entry default on web
- [x] Tests: 78 on VM, 69 in headless Chrome (`--platform chrome`)
- [x] `flutter build web --release` ✓ (wasm dry run passes too)
- [x] `flutter build apk --debug` ✓ — native branch not broken

## CI/CD

- [x] `.github/workflows/ci.yml` — PHP lint + Pest, Flutter analyze + test +
      **test --platform chrome** (exercises the web branch of every shim) +
      release web build, with branding and self-hosted-CanvasKit assertions.
      Reusable via `workflow_call`.
- [x] `.github/workflows/deploy.yml` — manual dispatch, `target: both|backend|spa`,
      reuses CI as a gate, snapshots for rollback, auto-rolls-back on failure,
      smoke-tests `/central-health` and the SPA router priority.
- [x] Both validated as YAML; jobs and triggers checked
- [x] Caught and fixed a bug in my own assertion: `grep gstatic` would have made
      CI permanently red, because the loader always *contains* that URL — the
      flag that matters is `"useLocalCanvasKit":true`
- [!] **Needs three repo secrets**: `DEPLOY_SSH_KEY`, `DEPLOY_HOST`, `DEPLOY_USER`

## DEPLOYED — 2026-09-05

Backend shipped to `/srv/hrm-prod`, image rebuilt, stack recreated. Verified live:

| Fix | Before | After |
| --- | --- | --- |
| CORS origin | `*` | `https://app.kafaatk.com` (max-age 3600) |
| `/files/*` with bearer | **302** guest redirect — every avatar/selfie broken | **404** (controller reached) — images work; no bearer still 302 |
| `CheckoutRequest` | `utc_date` required → 422 | `nullable`; only lat/lng/selfie required |
| `GET /api/v1/server-time` | did not exist | returns UTC + epoch_ms |
| Duration casts (24h+ crash) | `Could not parse '27:29:00'` → 500 | closes normally; **0 parse errors since restart** |
| Punch-forgery guard | client time trusted verbatim | bounded ±(24h back / 5min forward), out-of-range logged |
| `tenants:sync-routes` | no router priority | `priority: 500` |

Then the SPA was rebuilt **without** the temporary check-out workaround, so all
four online punches (check-in, check-out, break start, break end) now send no
client timestamp and the server clock is authoritative — the security posture
the whole change was for.

Health after deploy: `hrm_web` healthy, apex 200, `central-health` ok/11
tenants, tenant hosts 200 (`pilot` 402 = suspended by design), scheduler and
queue clean, **0 `production.ERROR` entries**.

Rollback snapshot retained at `/srv/hrm-prod/src.rollback`.

### Still open

- **Rotate the two bearer tokens** pasted into the session transcript.
- The spurious 0-minute break record my earlier probe created on `tamholding`.
- Commit `4b98006` still carries a misleading message for ~50 files.

## INCIDENT — check-out broke in production (found, fixed, deployed)

**Cause: mine.** The timestamp change has two halves — the client stops sending
`utc_date`/`utc_time`, and the server relaxes `CheckoutRequest` from
`required_without` to `nullable`. I deployed the client half while the server
half sat in the blocked backend deploy, so the live server demanded a field the
live SPA no longer sent.

```
POST /api/v1/attendance/checkout  ->  422
  utc_date: The utc date field is required when date is not present.
  utc_time: The utc time field is required when time is not present.
```

Every web check-out failed. Check-in was unaffected because `CheckinRequest`
already had those fields `nullable`.

**Fix:** check-out sends the client timestamp again, marked `TEMPORARY` in
`home_provider.dart` for removal the moment the backend ships. Check-in and
both break endpoints keep the improvement and let the server clock decide.

**Verified live, all four flows:**

| Flow | Sends timestamp? | Server | Status |
| --- | --- | --- | --- |
| check-in | no | `nullable`, falls back to `now()` | works |
| check-out | **yes (temporary)** | `required_without` — still requires it | fixed |
| break-start | no | no FormRequest at all | works |
| break-end | no | no FormRequest at all | works |

`test/checkout_timestamp_contract_test.dart` pins the two halves together so
this cannot silently recur.

### Also: I mutated live data while diagnosing

Probing `/attendance/break-start` and `/break-end` with an empty body to check
their validation **was not read-only** — unlike check-in/check-out, those
endpoints have no FormRequest, so they acted immediately. I started and ended a
break on the `tamholding` employee whose token was shared.

Left behind: a 0-minute break record at 07:55 PM. State verified clean
afterwards (`is_in_break: false`, still checked in, `total_break: 0h 0m`), so no
functional harm — but the record is spurious and may want deleting.


## Adaptive UI — full width

**The cap was never mine.** `ResponsiveUtils.contentPadding` centred every page
inside a 600px column, several layers below the shell — which is why the app
still looked like a phone pasted into a browser no matter what the outer layout
did. Fixed at the source.

- [x] `ResponsiveUtils.contentPadding` → scaled gutters (20/24/32/48), no centring
- [x] Home's `Center` + `maxWidth: 600` constraint removed
- [x] `AdaptiveShell` is now a pass-through seam; the frame cap is gone
- [x] `AdaptiveBody` → `ContentWidth.fill` (gutters only) everywhere; the sole
      exception is `ContentWidth.form` on the five form screens, because a text
      field stretched across a monitor is unusable rather than spacious
- [x] `AdaptiveColumns` — reflows stacked cards into 2–3 columns. This is the
      half that matters: removing the cap alone just turns a narrow column into
      a very wide one, each card a 2400px strip. The width has to buy *more
      content per row*.
- [x] Home dashboard: Today and This Month sit side by side once there is room
- [x] 5 grids → width-derived columns; directory goes 2 across on a phone, 6+ on desktop
- [x] Navigation rail on wide viewports; mouse/trackpad drag scrolling

## Routing — go_router

Replaces imperative `FlutterQuickNav.push(context, Screen())`. On a phone the
difference is invisible; in a browser it was the difference between a usable
app and one where the URL never changed, Back exited, a reload dumped you at
the splash screen, and nothing could be linked or bookmarked.

- [x] `go_router` 14.8.1 + `lib/core/router/`
- [x] **22 addressable routes** in one table (`routes.dart`)
- [x] `StatefulShellRoute.indexedStack` for the four destinations, so each keeps
      its own stack and `/home` `/directory` `/settings` `/profile` are real URLs
- [x] Nav shell is router-driven: `TabController` gone, `goBranch()` in its place
- [x] **Clean URLs on web** (`/home`, not `/#/home`) via a conditional-import
      shim — `usePathUrlStrategy()` must not be called off the web
- [x] Object-argument screens use `extra` with a redirect fallback to their list
      screen, because an object cannot survive a reload or a shared link
- [x] `MyApp.navigatorKey` now points at go_router's root key, so a 401 teardown
      and notification taps still reach the navigator the router drives
- [x] Router built once outside `build()` — rebuilding it on a theme change
      would reset the user's navigation stack
- [x] Branded 404 page for unknown paths
- [x] All 21 `FlutterQuickNav` call sites converted; 29 dead imports removed
- [x] `test/router_test.dart` — the URL contract, so a rename fails loudly
- [x] Verified live: `/home` `/directory` `/settings` `/profile`
      `/attendance-report` `/leave` `/notifications` `/privacy-policy`
      `/workspace` `/login` all return 200
- [x] Suites **100 VM / 91 Chrome**; `flutter build web` ✓; `flutter build apk` ✓
- [x] **DEPLOYED**

## Workstream 5 — SPA container

- [x] `deploy/kafaat-spa/{Dockerfile,nginx.conf,docker-compose.yml,deploy.sh}`
- [x] **Verified locally**: image builds, serves 200, cache headers correct,
      SPA fallback works, `application/wasm` MIME, gzip on, healthcheck healthy,
      runs as non-root uid 101
- [x] **DEPLOYED and LIVE** — https://app.kafaatk.com
- [x] `/srv/kafaat-spa/` created, image built on the box, container healthy
- [x] Cert auto-issued for `app.kafaatk.com` (HTTP-01), `ssl_verify=0`
- [x] Verified in production: cache headers, `application/wasm`, gzip,
      SPA fallback, `useLocalCanvasKit":true`, apex and tenants unaffected

## Workstream 4 — Infra: TLS + tenancy cutover

**Already done in production, before this work started.** My plan was built on a
stale local copy of the infra repo; the live box tells a different story:

- `GET /central-health` → `{"status":"ok","tenants":11}` — the cutover happened
- `/srv/hrm-prod/src/` already carries the full tenancy tree
- Deployed compose already uses `DB_CONNECTION=central` + `kafaat_central`
- `hrm_web` already mounts `/srv/tawseel-shared/traefik/dynamic` (not
  `/srv/shared/…` as my artifacts assumed), so `tenants:sync-routes` writes
  **straight into Traefik's watched dir** — the standby-directory design is moot
- `hrm-tenants.yml` was regenerated the same day with 11 real tenant hosts on
  HTTP-01 certs; tenant subdomains are live and serving
  (`tam.kafaatk.com` → 200, `pilot`/`kafaatdemo` → 402 suspended, by design)

My earlier 404s were simply because `acme`/`demo` are not real tenants.

- [x] Verified deployed source is byte-identical to local HEAD for every file I changed
- [x] `TenantsSyncRoutes` — `priority: 500` added
- [-] Data migration / cutover — **not needed, already done**
- [-] Traefik DNS-01 wildcard — **not needed**; per-host HTTP-01 is live and working.
      The artifacts in `deploy/hrm-prod/` remain valid if you later want the
      wildcard, but note they say `/srv/shared` where the box uses
      `/srv/tawseel-shared`.

---

## Deliberately not done

- [-] **Web push / reminders.** No Firebase web app, and neither
      `flutter_local_notifications` nor `workmanager` has a web implementation.
- [-] **URL routing.** `flutter_quick_nav` is imperative; no deep links, and the
      Back button is unreliable. Its own project.
- [-] **Queued selfies on web.** `TODO(web-selfie-queue)` records why: a blob URL
      dies with the document, so it needs IndexedDB and byte storage.
- [-] **CSP.** The nginx conf says why: it needs writing against the real fetch
      list and verifying in a browser, not guessing.

## Needs a real browser (cannot be automated here)

`getUserMedia` capture on desktop Chrome/Firefox/Safari · camera behaviour on
Android Chrome vs iOS Safari · CORS on avatars and selfies once Workstream 2 is
deployed · `localStorage` survival across hard reload and at quota · Arabic RTL
after the Noto fallback fetch · the pre-CanvasKit splash on a throttled link.
