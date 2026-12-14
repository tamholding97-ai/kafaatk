# 09 — Known issues and traps

The things that cost time, money or customer trust to learn. Organised by how
you will meet them: first the documentation that will actively mislead you,
then symptoms, then landmines, then the backlog.

---

## Documentation that was wrong

All found and corrected on **2026-10-08** by reading the code against the live
server. They are listed because similar drift will happen again, and because
anyone reading an older checkout will still hit them.

| What it said | What is true |
| --- | --- |
| `deploy/hrm-prod/RUNBOOK.md` — retire `tenants:sync-routes` once the `letsencrypt-dns` wildcard renews | **No such resolver exists.** TLS is per-host HTTP-01. Following it would have broken TLS for every new tenant, ~60 days after the cutover. Section rewritten. |
| Both repo `docker-compose.yml` files defaulted to `certresolver=letsencrypt-dns` + `sans=*.kafaatk.com` | Neither works here. Deploying either would cost the apex its certificate. Defaults corrected; the undeployed redesign is now `docker-compose.proposed.yml` with a blocker header. |
| `DEPLOYMENT.md` — `BILLING_GATEWAY=manual`, `BILLING_ALLOW_MANUAL_GATEWAY`, `BILLING_MANUAL_WEBHOOK_SECRET` | None exist. The manual gateway was removed in `685032c`. Setting it throws `RuntimeException: Unknown billing gateway [manual]`. |
| `database/schema/README.md` — "62 tables, 0 `company_id` columns, 0 FKs to `companies`, 123 FKs" | **64 tables, 38 with `company_id`, 38 FKs to `companies`, 161 FK clauses.** Those figures described an abandoned design, and contradicted the same file's own "Keeps `company_id`" section. Corrected. |
| `database/schema/README.md` — "the committed `vendor/` ships no test framework" | PHPUnit and Pest are both present; `composer test` works. Corrected. |
| `config/tenancy.php` — "the test `central domains stay in sync` asserts they cannot drift" | The test did not exist. **It does now** — `tests/Feature/Tenancy/CentralDomainsInSyncTest.php`. |
| `docs/tenancy-audit.md` | A **pre-conversion** audit. Many defects it describes are fixed. Header added. |
| `CLAUDE.md` | Described the pre-SaaS single-database system. Rewritten. |

**The lesson worth keeping:** every one of these was a document describing an
*intention* that later changed, with nothing to force the document to change
with it. When you decide not to do something you have already written down, go
back and delete the writing.

---

## Symptoms and their real causes

### "The customer says their admin password is wrong"

Usually not a password. A `users` row alone does not make a usable admin — the
vendor's app needs a duty schedule, attendance configuration and permission
rows too. See [02](02-creating-a-tenant.md#the-admin-usability-trap).

```bash
docker exec hrm_web php artisan tenants:repair-admins --dry-run
```

### "A new workspace won't load"

Almost always missing from the generated Traefik router file, so Traefik never
requested a certificate and the TLS handshake fails before any HTTP. The app
logs are empty because the app never saw the request.

```bash
docker exec hrm_web php artisan tenants:sync-routes
```

### "Some tenants are down but the main site is fine"

Suspect the hardcoded `http://hrm_web:8080` in `TenantsSyncRoutes.php:148`. The
apex routes via Docker labels and keeps working; tenants route via the
generated file and do not. Renaming the web container produces exactly this.

### "An employee is stuck on break and the app won't open"

The mobile app locks behind a full-screen overlay for as long as status is
`break`, so it reads as a crash. `app:auto-check-out` only considers
`status='active'` duty schedules, so an employee on a `pending` schedule was
never scheduled for checkout by any path. The hourly
`app:close-stale-attendance` sweep is the fail-safe; it ignores schedules and
works from each row's own stamped `auto_check_out_time`.

### "Check-out returns 500"

Historically: six duration columns on `Attendance` were cast
`datetime:H:i:s`. A shift longer than 24 hours produces `"27:29:00"`, which
`Carbon::parse` rejects. The casts were removed. **Durations are not
datetimes** — do not re-add them.

### A fleet command logs `Database connection [tenant] not configured`

**This is noise, not a failure.** `tenants:repair-admins` is the usual place you
meet it. The command completes correctly, reports its results and **exits 0** —
then a `production.ERROR` with a 30-frame stack trace appears in the log.

What is happening:

```
Cache::flexible(...)            called inside tenant context
  -> schedules a DeferredCallback to refresh the stale value
     -> the callback runs at the END of the command lifecycle
        -> by then tenancy has ENDED, so the `tenant` connection is gone
           -> DatabaseLock->acquire() inserts into cache_locks -> throws
              -> wrapped in rescue(), so it is caught and LOGGED, never thrown
```

Call sites that can trigger it: `helpers.php:57`, `:64`, `:237`
(`globalSetting()`, `hasPermission()`), `app/Models/User.php:113`,
`app/View/Components/Sidebar.php:31` — all `Cache::flexible(..., [3600, 7200], ...)`.

Harmless today, but it buries real errors in noise and will cost somebody an
afternoon. The fix is to flush deferred callbacks **before** ending tenancy in
`tenants:run-each` and the fleet commands, or to avoid `flexible()` in console
context. Treat the log line as a known-benign signature until then.

### "All images and uploads 404 in the SPA"

`/files/{path}` must accept `auth:web,sanctum`. With `auth` alone it 302s every
bearer-token request. Also check `config/cors.php`.

### "Settings from another company are showing"

Fixed, but know the shape: `globalSetting()` caches with `rememberForever()`
under process-wide keys. Under a shared cache store, whichever tenant warms the
cache first publishes its branding, currency and policy text to everyone.
`PrefixCacheTenancyBootstrapper` scopes the keys. If you add a new
`rememberForever()` in tenant context, make sure it goes through the same path.

---

## Landmines

Things that are quiet until they are not.

### `SESSION_DOMAIN` must stay empty

Setting `.kafaatk.com` scopes one session cookie across the apex and every
tenant host: **one login authenticates you into every workspace.** Host-only
cookies are the entire tenant session boundary. One character, total loss of
tenant isolation, no error.

### Never drain the `deferred-optimize` queue

`artisan optimize` can never succeed here — `route:cache` cannot serialise the
Closure routes and exhausts memory. `AppServiceProvider` queues an `optimize`
job on every boot; it is parked on an unworked queue on purpose. Draining it
puts the worker into an OOM loop.

### Never run the vendor `/install` wizard

`HandlerRepository::handlerFinished()` **drops every table** and re-imports the
single-tenant dump. It is disabled via `extra.laravel.dont-discover`.

### Never run `app:auto-database-backup`

Writes dumps to `public_path('database-backups')` — a downloadable copy of a
customer's entire database at a guessable URL. Use `tenants:backup`.

### Never run a bare `php artisan migrate`

Module providers register *tenant* migrations with the default migrator. Run
against central they fail and leave the central schema half-built. Use
`migrate:central` or `tenants:migrate-all`.

### `tenant:provision` does not create a reachable tenant

Database only — no central rows, no domain, no route. See
[02](02-creating-a-tenant.md).

### `CompanyBranchTrait` is disabled in console context

Commands and jobs see unscoped data inside the tenant database. Harmless with
one company per tenant, but do not *rely* on the scope in anything you write.

### Central route names must be `central.`-prefixed

The panel and redirects resolve by name. An unprefixed name silently resolves
to a tenant route or not at all.

### Backups are on the same disk as the databases

Covers a bad migration or a wrong `DELETE`. Does **not** cover losing the
volume or the host. This is the single largest resilience gap in the platform.

### Repo access equals Android release-signing authority

The keystore and its passwords are committed. See
[08](08-access-and-credentials.md#act-on-first).

---

## Real defects, not yet fixed

| Issue | Impact | Notes |
| --- | --- | --- |
| **`tamholding` is 2 migrations behind** | Provisioned 2026-09-02, after two module migrations were added; the baseline does not include them. Push-notification tables are missing in that tenant. | `tenants:migrate-all --tenant=tamholding`. Nothing schedules this command — any tenant created after a module migration lands has the same gap. |
| **Platform mail is not configured** | Signup confirmations, invoices and dunning notices are **silently discarded**. A customer is suspended after 14 days without ever being told a payment failed. | Operator panel → Mail settings. This is the single standing `platform:health` problem. |
| **Stripe is in test mode** | No real payment has ever been taken. The 14 paid invoices and 57,389 total in the central database are test data. | Do not report billing figures as revenue. See the go-live checklist in [04](04-billing-subscriptions.md#billing-is-not-live-yet). |
| **Subdomain pattern allows underscores** | A signup as `acme_corp` gets a database and a Traefik rule, then Let's Encrypt refuses the certificate — underscores are illegal in DNS hostnames (RFC 1123). | Latent; no current tenant has one. `AvailableSubdomainTest` actively asserts `acme_industrial` is **accepted**, so fixing it means changing that test too. Tighten `tenancy_domains.pattern` to `/^[a-z][a-z0-9]{1,39}$/`. |
| **Operator roles not enforced** | `--role=support` restricts nothing. Any active operator can suspend customers and impersonate users. | Treat every operator account as fully privileged until authorisation is added at the route layer. |
| **`TenantImpersonator::end()` is never called** | No "end impersonation" route, so the audit records starts without durations. | The session ends when the token expires or the operator logs out. |
| **`TOKEN_TTL_SECONDS` is decorative** | Used only in the audit record; the real TTL is stancl's `UserImpersonation::$ttl`. Changing the constant changes the log, not the behaviour. | |
| **`markPaid` does not reactivate** | An operator marks an invoice paid and the customer is still locked out. | Reactivate explicitly. |
| **Two divergent Flutter trees** | Both build `com.sayndtech.kafaatk` v1.0.2+4 with the same keystore, and they are **not the same app**. | Build mobile from `Flutter/source_code/` only. See [07](07-mobile-and-web-apps.md). |
| **`Flutter/source_code/` has no tests** | `flutter test` there has nothing to run. | `web-app/` has a suite CI runs; port it. |
| **`TenantsSyncRoutes` uses `env()` not `config()`** | Safe only because config caching can never succeed here. | Would silently fall back to the default if that ever changed. |
| **Test tenants in production** | Six of eleven tenants look like build artifacts, each consuming a certificate and a nightly backup. | See [05](05-operations-runbook.md#tenant-inventory). |
| **Live compose file is not generated from the repo** | Three copies, one authoritative, kept in sync by hand. | See [06](06-deployment.md). |

---

## Telling vendor code from ours

Useful when deciding whether to fix something or work around it.

**Vendor (TrustedHRM):** `Modules/*`, most of `app/Models/`,
`app/Repositories/`, `app/Http/Controllers/` outside `Central/`,
`resources/views/` outside the central and error views, `database/sql/hrm_regular.sql`.
Changes here are re-broken by a vendor update and are usually best done as a
module or a trait graft (`ConditionalTraitRegistry`).

**Ours:** everything under `app/Models/Central/`,
`app/Http/Controllers/Central/`, `app/Services/Tenancy/`,
`app/Services/Billing/`, `app/Tenancy/`, `app/Console/Commands/tenants*` and
`billing*`, `config/tenancy*.php`, `config/billing.php`, `database/schema/`,
`deploy/`, `web-app/`, and these documents.

The vendor's conventions still apply inside their code — thin controller →
repository, `throwException()`/`catchHandler()`, `successResponse()`,
`_trans()`, the four settings tables, permission strings in
`app/Permissions/*.json`. Read `CLAUDE.md` for those.

> `_trans('common.Some text')` **writes the key back into `lang/*.json` if it is
> missing.** Calling it with a new string mutates the language files at runtime.
> That is why `hrm_lang` is a candidate for a named volume — see
> `docker-compose.proposed.yml`.
