# Tenancy Audit — TrustedHRM → Multi-Tenant SaaS (Phase 0)

> ## 📅 HISTORICAL — this is the PRE-conversion audit, dated 2026-07-30
>
> **Do not read this as a description of the current system.** It was written
> before any multi-tenancy code existed, to decide whether and how to do the
> conversion. The conversion then happened (Aug 2026) and most of what this
> document flags as a defect has been fixed, including:
>
> | § | Finding | Now |
> | --- | --- | --- |
> | 7.2 | Session cookie scope | Fixed — `SESSION_DOMAIN` pinned empty, host-only cookies |
> | 8.1 | Scheduled tasks ran globally with tenancy off | Fixed — everything tenant-facing runs via `tenants:run-each` |
> | 10.1 | `globalSetting()` cache keys collide across tenants | Fixed — `PrefixCacheTenancyBootstrapper` |
> | 12 | Queue jobs not tenant-aware | Fixed — `QueueTenancyBootstrapper`, proven by `scripts/verify_jobs.php` |
> | 14.1–14.3 | Isolation gaps | Fixed — see `docs/handover/01-tenancy-architecture.md` |
>
> **For the system as it actually is, read [`docs/handover/`](handover/README.md).**
>
> Kept because the analysis of the vendor's original `company_id` model, and
> the reasoning behind the database-per-tenant decision, is still the best
> explanation of *why* the architecture looks the way it does.

**Status:** Audit only. No production code has been written. Phase 1 is gated on approval of this document.
**Date:** 2026-07-30
**Scope:** `Web/source_code` (Laravel 12 web + mobile API) and `Flutter/source_code` (employee app).
**Root domain:** `kafaatk.com` — apex = central/super-admin, `*.kafaatk.com` = tenants.

---

## 1. Executive summary

**This application is not a greenfield single-tenant app. It is a de-SaaS'd fork of a product that was already multi-tenant**, with roughly 60% of a shared-database `company_id` tenancy model still present and roughly 40% of the enforcement missing. The evidence is unambiguous:

- A `companies` table exists with `subdomain`, `is_subscription`, and `status enum('pending','active','inactive','approved')` — `database/sql/hrm_regular.sql:319-341`.
- A dead `stancl/tenancy` exception string is still handled — `app/Exceptions/Handler.php:76` matches `"Tenant could not be identified on domain"`, verbatim from that package. The package itself is **not installed** (`vendor/stancl` absent; 0 hits in `composer.lock`).
- A seeder writes a `saas_company_id` column that does not exist — `database/seeders/Admin/CompanySeeder.php:24`.
- Broadcast channel names are already company-suffixed — `app/Models/User.php:406` builds `user_{id}_company_{company_id}`.
- A global scope (`CompanyBranchScope`) and trait (`CompanyBranchTrait`) exist and work — for the 25 of 56 models that use them.

The critical consequence: **the remaining gaps do not fail loudly, they fail silently and in the direction of data disclosure.** Tenant resolution falls back to "the first company in the table" instead of throwing. 24 tables default `company_id` to `'1'`. Tenancy is switched off entirely in console context, so every queued job and cron reads all tenants and writes to company 1. Settings that *are* correctly scoped per-company are then cached under a single global key forever.

**Decision taken (by the product owner, recorded here):** convert using **database-per-tenant** via `stancl/tenancy` multi-database mode, rather than finishing the existing shared-database model. The rationale and the tradeoffs are in §3, and the alternative that was considered and declined is in §4. The schema is clean enough to support this — see §5.

**The single most important thing this audit found**, and the reason the isolation harness in §11 matters more than any individual fix: *isolation in this codebase is currently opt-in*. It depends on a developer remembering to add a trait to a model or a `->companyBranchFilter()` to a query. Every place that forgetting has already happened is a live cross-tenant read or write. Database-per-tenant converts isolation from opt-in to structural, which is precisely why it is the right call despite the migration cost.

---

## 2. How to read this document

| Section | Contents |
| --- | --- |
| §3 | The chosen architecture and its concrete implications |
| §4 | The alternative considered and why it was declined |
| §5–§16 | Audit findings by category, every item with `file:line` |
| §17 | Direct answers to the questions posed in the brief |
| §18 | Conversion requirements that overlap known operational issues |
| §19 | Flutter / mobile readiness |
| §20 | Effort estimate per phase |
| §21 | What is explicitly out of scope |

Every `file:line` reference in this document was mechanically verified against the working tree on 2026-07-30. Where an earlier draft finding proved inaccurate, the corrected version is what appears here (see §16.3 for one such correction).

---

## 3. Chosen architecture: database-per-tenant

### 3.1 Topology

```
                    CENTRAL DOMAIN — kafaatk.com (apex/www)
     super-admin ─►  /admin/dashboard      (Phase 6)
     public      ─►  /signup               (Phase 3)
                 ┌──────────── CENTRAL DB ─────────────┐
                 │ tenants · domains · plans            │
                 │ subscriptions · invoices · payments  │
                 │ super_admins · audit_logs            │
                 └──────────────────────────────────────┘
                          │ provisioning job creates one DB per tenant
      ┌────────────────────┼────────────────────┐
      ▼                    ▼                    ▼
 acme.kafaatk.com   globex.kafaatk.com      …N tenants
 ┌──────────────┐   ┌──────────────┐      ┌──────────────┐
 │ tenant app   │   │ tenant app   │      │ tenant app   │
 │ + mobile API │   │ + mobile API │      │ + mobile API │
 │ DB: tenant_  │   │ DB: tenant_  │      │ DB: tenant_  │
 │ acme (62 tbl)│   │ globex       │      │ …            │
 └──────────────┘   └──────────────┘      └──────────────┘
      ▲
      │ HTTPS + Bearer token
 ┌──────────────┐  1) scan company QR → app pins acme.kafaatk.com
 │ Flutter app  │  2) email+password login → acme's tenant DB
 │              │  3) "switch company" → clears tenant + offline queue
 └──────────────┘
```

### 3.2 Central database (new)

Holds only the operator's view of the business. **No employee, attendance, or payroll data.**

| Table | Purpose |
| --- | --- |
| `tenants` | stancl core: id + `data` JSON (company name, status, timezone, currency, branding) |
| `domains` | subdomain / custom domain → `tenant_id` |
| `plans` | limits (max employees, max branches, feature flags), price, currency |
| `subscriptions` | tenant_id, plan_id, status, trial_ends_at, grace period, period dates |
| `invoices`, `payments`, `webhook_events` | Phase 4; `webhook_events` carries the idempotency key |
| `super_admins` | separate central auth guard — **not** tenant users |
| `audit_logs` | impersonation and admin actions (Phase 3) |
| central `jobs` / `failed_jobs` | provisioning status and failure visibility |

### 3.3 Tenant databases

One database per tenant (`tenant_<id>`), created by the provisioning job, containing the existing 62-table HRM schema for exactly one company.

### 3.4 Request resolution — and the fail-closed requirement

The hostname determines the connection. `kafaatk.com` → central. `*.kafaatk.com` → the tenancy middleware resolves the tenant from `domains` and swaps the default connection before application code runs.

**This must replace, not wrap, the current resolution.** The existing `getCompanyId()` is fail-open:

```php
// app/Helpers/helpers.php:411-428
function getCompanyId()
{
    if (Session::has('session_company_id')) {          // :413 — trusted unconditionally, never re-validated
        return Session::get('session_company_id');
    }
    $companyId = Company::where(function ($q) {
        $segments = $segments = explode('.', request()->getHost());   // note: double assignment typo
        $q->where('subdomain', request()->getHost())
          ->orWhere('subdomain', array_shift($segments));
    })->first()?->id ?? Company::first()?->id;          // :422 — FAIL OPEN to the lowest-id company
    Session::put('session_company_id', $companyId);     // pinned into the session, even for guests
    return $companyId;
}
```

Because the seeded `companies.subdomain` is `NULL` (`hrm_regular.sql:348`), **step 2 never matches today and 100% of resolution goes through the fail-open branch.** `getBranchId()` (`helpers.php:431-439`) similarly falls back to `1`.

Required behaviour: an unresolvable host raises and aborts the request. No default tenant, no first tenant, no central fallback. This directly satisfies constraint #4 of the brief.

### 3.5 Implications that must be planned for

1. **`composer require` is blocked.** `composer.json:54-58` defines `pre-install-cmd` and `pre-update-cmd` that print `INSTALL COMMAND BLOCKED` / `UPDATE COMMAND BLOCKED` and `exit(1)`. Installing `stancl/tenancy` requires `--no-scripts`, followed by `composer dump-autoload --no-scripts` and `php artisan package:discover`. One-time, out-of-band, and must be documented for the deploy runbook. (Note the shipped `composer setup` script at `composer.json:88` itself calls `composer install` and is therefore already dead.)

2. **There is no migration baseline.** `database/migrations/` contains only a `.DS_Store`. The 62-table schema exists solely as the dump at `database/sql/hrm_regular.sql`. Provisioning a tenant DB requires either an authored baseline migration set or a dump-based template applied per tenant. **This is the largest single task in Phase 1** and its output is what Phase 8's fan-out migration runner operates on.

3. **`company_id` / `branch_id` become vestigial inside a tenant DB.** With one company per database the global scope is a no-op. Recommendation: leave the columns in place (harmless, avoids a risky data migration), retire `CompanyBranchScope` inside tenant context, and keep `branch_id` — branches remain a real intra-tenant concept. The current `companies` row's identity and settings migrate *up* into the central `tenants` record at provisioning.

4. **Only 11 module tables have migrations** (`Modules/*/database/migrations/`): Bulletin ×1, EmployeeDocuments ×5, EmployeePerformance ×1, EmployeeRewards ×2, Notification ×1, SelfieBasedAttendance ×1. These already run per-module and will need to run per-tenant.

---

## 4. Alternative considered: shared-database `company_id`

Recorded for completeness. **Not the chosen path.**

The app already leans this way: 38 of 62 tables carry `company_id`, `users.email` is deliberately *not* globally unique (per-company uniqueness is already enforced in application validation — `app/Http/Requests/User/EmployeeSetupRequest.php:24,29,33`), and a working global scope exists. Finishing it would mean extending trait coverage, adding `company_id` to the 14 tables missing it, converting fail-open to fail-closed, and company-keying every cache entry.

It was declined because isolation would remain **opt-in and permanently auditable** — every new query, every addon, every future developer is one forgotten `->companyBranchFilter()` away from a leak, and §9 shows that has already happened repeatedly. Database-per-tenant makes isolation structural. The stated priority in the brief is isolation over cleverness, and physical separation is the strongest available boundary.

Honest tradeoffs accepted with the chosen path: harder cross-tenant analytics, N migrations to run per release, higher per-tenant infrastructure overhead, and the migration-baseline work in §3.5(2). At the target scale (~200 tenants, 50–500 employees each) these are all manageable on a single MySQL server with the tooling in Phase 8.

---

## 5. Schema

### 5.1 Table inventory — 62 tables (verified)

```
addon_settings, appointments, appointment_notes, attendances, attendance_configurations,
awards, award_types, branches, brand_settings, bulletins, cache, cache_locks, companies,
countries, database_backups, date_formats, departments, designations, documents,
document_settings, duty_schedules, employee_lifecycles, expense_claims, failed_jobs,
holidays, holiday_applied_departments, integrations, integration_settings, jobs, languages,
leave_assigns, leave_requests, leave_types, migrations, notices, notice_departments,
notifications, password_resets, pay_slips, performances, personal_access_tokens, promotions,
resignations, roles, role_wise_permissions, salary_configurations, salary_generates, sessions,
settings, sticky_notes, support_tickets, terminations, ticket_replies, users, user_documents,
user_document_requests, user_document_types, user_duty_schedules, user_infos,
user_personal_documents, user_wise_permissions, weekends
```

### 5.2 Central vs tenant classification

| Classification | Tables |
| --- | --- |
| **Central (new, to be created)** | `tenants`, `domains`, `plans`, `subscriptions`, `invoices`, `payments`, `webhook_events`, `super_admins`, `audit_logs` |
| **Central (migrates up from tenant)** | `companies` — its identity/settings become the central `tenants` record |
| **Shared reference data** | `countries` (static ISO data — replicate into each tenant DB or serve from central; replication is simpler) |
| **Tenant (everything else)** | The remaining 60 tables, including all framework tables (`cache`, `jobs`, `failed_jobs`, `sessions`, `migrations`) which get per-tenant instances |

### 5.3 Tables carrying `company_id` today — 38

appointments, attendances, awards, award_types, branches, brand_settings, bulletins, database_backups, date_formats, departments, designations, documents, document_settings, duty_schedules, expense_claims, failed_jobs, holidays, integrations, jobs, languages, leave_assigns, leave_requests, leave_types, notices, notifications, pay_slips, performances, roles, salary_generates, settings, support_tickets, ticket_replies, users, user_documents, user_document_requests, user_document_types, user_personal_documents, weekends.

### 5.4 Tenant tables with **no** `company_id` — verified absent

Confirmed by scanning each `CREATE TABLE` block:

| Table | Data sensitivity |
| --- | --- |
| `salary_configurations` | **Payroll — salary, allowances, deductions** |
| `user_infos` | **Employee PII** |
| `user_wise_permissions` | **Authorization data** |
| `role_wise_permissions` | **Authorization data** |
| `integration_settings` | **SMTP / AWS / Pusher credentials** |
| `attendance_configurations` | Per-user attendance rules |
| `promotions`, `resignations`, `terminations` | HR records |
| `employee_lifecycles` | HR audit trail |
| `user_duty_schedules` | Shift assignments |
| `addon_settings` | Feature flags |
| `sticky_notes`, `appointment_notes` | User content |
| `holiday_applied_departments`, `notice_departments` | Pivots |
| `personal_access_tokens`, `password_resets`, `sessions` | Auth surface |

Under database-per-tenant this list stops being a leak vector — separation is physical. It is recorded because it is decisive evidence that the shared-DB path would have required schema work on payroll, PII, and authorization tables, and because §8.1 shows one of these tables makes a scheduled job unfixable without a migration.

### 5.5 `DEFAULT '1'` — the silent misfiling vector

24 tables declare `company_id bigint UNSIGNED NOT NULL DEFAULT '1'`: appointments, attendances, database_backups, departments, designations, documents, duty_schedules, expense_claims, languages, leave_assigns, leave_requests, leave_types, notices, notifications, pay_slips, roles, salary_generates, settings, support_tickets, ticket_replies, users, user_documents, user_document_requests, weekends. `users.branch_id` is likewise `NOT NULL DEFAULT '1'`.

Combined with §7.2 (auto-fill disabled in console), any insert from a worker, seeder, or command **silently attributes the row to company 1** rather than failing. In the target architecture these defaults become meaningless, but they must be dropped as part of the tenant baseline schema so that a future regression cannot resurrect the behaviour.

### 5.6 UNIQUE constraints

| Line | Constraint | Impact |
| --- | --- | --- |
| `hrm_regular.sql:2220` | `integrations_slug_unique (slug)` | Would break shared-DB; **harmless per-tenant** |
| `hrm_regular.sql:2429` | `support_tickets_code_unique (code)` | Would break shared-DB; **harmless per-tenant** |
| `hrm_regular.sql:2501` | `user_document_types_name_unique (name)` | Would break shared-DB; **harmless per-tenant** |

**`users.email` has no unique index** — `ALTER TABLE users` (`hrm_regular.sql:2457`) declares only the primary key and foreign-key indexes. Uniqueness is enforced in application validation, already scoped per company (`EmployeeSetupRequest.php:24`). Under database-per-tenant, a per-database unique index on `users.email` becomes both safe and desirable, and should be added to the tenant baseline.

### 5.7 Model ↔ table mismatches that throw today

- `NoticeDepartment` uses `CompanyBranchTrait`, but `notice_departments` has neither `company_id` nor `branch_id` → `SQLSTATE 42S22` on any web-context query.
- `app/Models/User.php:136` filters on `status_id`, a column that does not exist (`users` has `status`).
- `app/Models/Role.php:47-50` defines `scopeBranch()` filtering `branch_id`, a column absent from `roles`. Never called.
- `app/Models/Setting/Setting.php:13` lists `'name'` in `$fillable`; the column is `key`.
- `CompanyBranchScope.php:20` exempts `company_configs`, a table that does not exist anywhere in the schema.

These are pre-existing defects, listed because the tenant baseline schema authoring in Phase 1 must resolve each one rather than faithfully reproducing a broken schema.

---

## 6. Raw SQL

**Total surface: 12 sites.** This is unusually small and is the strongest technical argument that connection-swapping will work cleanly.

| Pattern | app/ | Modules/ | routes/ |
| --- | --- | --- | --- |
| `DB::select` | 0 | 0 | 0 |
| `DB::statement` | 0 | 1 | 2 |
| `DB::raw` | 0 | 0 | 0 |
| `DB::unprepared` | 0 | 0 | 0 |
| `whereRaw(` | 0 | 0 | 0 |
| `selectRaw(` | 1 | 2 | 0 |
| `havingRaw(` / `orderByRaw(` | 0 | 0 | 0 |
| `DB::table(` | 3 | 3 | 0 |

**No query anywhere hardcodes a database name** — one of the failure modes the brief asked to check explicitly. Connection-swapping is therefore safe for all 12.

Individual sites:

- `app/Repositories/UserRepository.php:627` — `DB::table('location_logs')->where('user_id', $request->user)`. Table does not exist in the schema; `$request->user` is client-supplied with no ownership check. If a module ever creates this table, it is an unscoped location-history read.
- `app/Repositories/UserRepository.php:493` — `DB::table('sessions')->where('user_id', …)->delete()`. Becomes per-tenant automatically.
- `app/Providers/AppServiceProvider.php:127` — `DB::table('jobs')->where('payload','like','%optimize%')->exists()`, executed on every uncached boot. An unindexed full scan; under per-tenant connections it runs against whichever DB is current.
- `Modules/ApiVersion1/app/Http/Controllers/Auth/PasswordResetController.php:41,64,80` — `DB::table('password_reset_tokens')`, keyed on email alone. Note the table in the dump is `password_resets` while `config/auth.php:96` points at `password_reset_tokens` — the table does not exist under the name queried. Per-tenant databases resolve the cross-tenant ambiguity; the naming mismatch still needs fixing.
- `selectRaw` sites are aggregate-only and constrained to `Auth::id()`: `app/Repositories/DashboardRepository.php:92-104`, `Modules/Notification/app/Repositories/NotificationRepository.php:29-35`, `Modules/ApiVersion1/app/Http/Controllers/LiveChatController.php:50-53`.
- `routes/web.php:238,245,252` — `DB::statement` inside unauthenticated maintenance routes. See §18.

---

## 7. Global and static state

### 7.1 Tenant resolution
Covered in §3.4. Fail-open, session-pinned, never re-validated against the host or against `Auth::user()->company_id`. **No tenancy middleware exists** — `bootstrap/app.php:27-36` registers only `PermissionCheck`, `xss`, `IsDemoMode`, `LocalizationMiddleware`.

### 7.2 The console kill-switch — the structural defect

```php
// app/Traits/CompanyBranchTrait.php:12-35
protected static function bootCompanyBranchTrait()
{
    if (! app()->runningInConsole()) {        // :14 — read scope AND write auto-fill both disabled
        static::addGlobalScope(new CompanyBranchScope);
        static::creating(function ($model) {
            if (! Auth::check()) {
                return false;                 // :18-20 — silently CANCELS the insert
            }
            // … auto-fill company_id / branch_id …
        });
    }
}
```

Three distinct problems:

1. **Every queue worker, scheduled command, and artisan invocation runs with zero tenancy** — no read filter and no write attribution.
2. **Console-created rows land in company 1** via the schema defaults in §5.5.
3. **`return false` in `creating` silently cancels the save.** Any create without an authenticated user succeeds as a no-op with no exception. A public tenant-signup flow (Phase 3) would hit this on day one.

Additionally, `Schema::hasColumn()` is called on **every insert**, an information_schema round-trip per row.

In the target architecture this trait is retired inside tenant context (§3.5.3), and jobs/commands must instead initialize tenancy explicitly — see §8.

### 7.3 Boot-time configuration from the database

`app/Providers/AppServiceProvider.php` overrides framework config at boot from database rows, none of it tenant-scoped:

| Config | Source | Line |
| --- | --- | --- |
| `filesystems.default` | `globalSetting('default_storage','integration')` | :74 |
| `mail.default`, `mail.mailers.smtp.*`, `mail.from.*` | `globalSetting(…,'integration')` | :76-83 |
| `filesystems.disks.s3.*` (key, secret, region, bucket, endpoint) | same | :86-95 |
| `broadcasting.connections.pusher.*` | `setPusherConfig()` | :100-122 |

These come from `integration_settings`, which has **no `company_id`** (§5.4). A provider's `boot()` runs **once per process**, long before any request or tenant is known. Under a long-running worker or Octane this would leak one tenant's SMTP password into another tenant's mail send.

**Phase 2 requirement:** move all of this out of `boot()` into a per-request tenant-bootstrapper that runs after tenancy is initialized, and re-runs on every tenant switch inside a worker.

Two further boot-time issues: the entire boot body is wrapped in `try/catch` that logs and continues (`:49-66`), and **six observers are registered inside that try block** (`:50-55`) — a transient DB error at boot silently deregisters `SettingObserver`, `UserObserver`, `UserWisePermissionObserver` and others, so cache invalidation vanishes with only a log line.

### 7.4 Other global state

- `app/Services/FileUploadService.php:11` — `define('ROOT_PATH', 'uploads/'.date('Y/m/d').'/')`. A compile-time `define()`, so in a long-running worker the date is frozen for the process lifetime.
- `app/Helpers/helpers.php:558-600` — `_trans()` writes missing keys back to `lang/{locale}/*.json` **during the request**, with no locking. Concurrent tenants corrupt each other's language files; on a read-only filesystem every string silently falls back.
- `config/app.php:72` — `timezone` is the hardcoded literal `'UTC'`, not env-driven.

---

## 8. Queued jobs and scheduled tasks

### 8.1 Scheduler — `routes/console.php`

| Line | Schedule | Tenant-aware? |
| --- | --- | --- |
| :6 | `queue:work --stop-when-empty` — **commented out** | The `default` queue has no scheduled worker. `DatabaseBackupJob`, `ScheduleAutoCheckoutJobs`, and the `User*CheckJob`s never run without Supervisor. Silent failure mode. |
| :8 | `queue:work --queue=import --stop-when-empty` every minute | Worker only |
| :10 | `app:user-status-check` every 6 hours | ❌ **No company iteration** |
| :12 | `app:auto-check-out` daily 00:00 | ❌ **No company iteration** |
| :14-19 | `app:auto-database-backup` — commented out | Hardcodes `Company::first()` |

**`app:user-status-check`** (`app/Console/Commands/UserStatusCheck.php:35-69`) queries `Termination`, `Resignation`, and `Promotion` with no company filter and dispatches in chunks of 50. Those three tables have **no `company_id` column at all** (§5.4) — filtering is not merely omitted, it is impossible without a schema change. One cron tick processes every tenant's terminations, promotions, and resignations in a single pass; a failure in one tenant's data aborts the chunk and silently skips the rest. This is the "scheduler running a job once globally instead of once per tenant" failure mode from the brief, and it is operating on employment status.

**`app:auto-check-out`** (`app/Console/Commands/AutoCheckOut.php:31`) reads `DutySchedule::where('status','active')->get()` — the model *does* use the trait, but the scope is disabled in console, so it iterates every tenant's shifts. Line `:35` falls back to a hardcoded **`'Asia/Dhaka'`** timezone for any tenant that has not set one, firing auto-checkout at the wrong wall-clock time. Lines `:55-59` dispatch `company_id`/`branch_id` in the payload, which the receiving job then ignores (§8.2).

**Phase 2 requirement:** every schedule entry becomes a per-tenant fan-out (`tenants()->each(...)` or `--tenant=` per invocation), with per-tenant failure isolation so one tenant's bad row cannot skip the others. Payroll and auto-checkout are the dangerous ones.

### 8.2 Jobs — none carry tenant context

| Job | File | Captures tenant? | Writes tenant data? |
| --- | --- | --- | --- |
| `ScheduleAutoCheckoutJobs` | `app/Jobs/ScheduleAutoCheckoutJobs.php:20,31` | Receives `company_id`/`branch_id` in the payload but **never reads them** | ✅ `attendances` |
| `UserPromotionCheckJob` | `app/Jobs/UserPromotionCheckJob.php:22` | ❌ | ✅ `users.designation_id`, `promotions` |
| `UserResignationCheckJob` | `app/Jobs/UserResignationCheckJob.php:22` | ❌ | ✅ `users.status` |
| `UserTerminationCheckJob` | `app/Jobs/UserTerminationCheckJob.php:22` | ❌ | ✅ `users.status` |
| `UserAttendanceCheckJob` | `app/Jobs/UserAttendanceCheckJob.php:22` | ❌ | ✅ `attendances.check_out` |
| `DatabaseBackupJob` | `app/Jobs/DatabaseBackupJob.php:34` | ❌ (only `backupId`, `filepath`) | ✅ whole-DB dump |
| `NotificationJob` | `Modules/Notification/app/Jobs/NotificationJob.php:27` | ⚠️ receiver array carries `company_id`, copied through by `NotificationService:25-26` | The only job that stamps tenancy |

`ScheduleAutoCheckoutJobs::handle()` calls `syncAttendance()` (`app/Traits/LogAttendance.php:31`), which at `:47` evaluates `$this->user->branch_id !== getBranchId()`. In a worker there is no `Auth::user()`, so `getBranchId()` returns the literal `1` — the guard rejects every user outside branch 1 and admits branch-1 users of any company.

`UserStatusCheck.php:42,53,68` passes whole Eloquent **collections** into jobs that use bare `Queueable` without `SerializesModels`, so full model graphs are PHP-serialized into the shared `jobs` table.

`app/Traits/LogAttendance.php:88` and `app/Repositories/NoticeRepository.php:64,120` dispatch to `Modules\SocialNotify\Jobs\SocialNotifyJob` and `NotifyDepartmentJob` — classes from modules **not present in this build**, guarded by `isModuleActive()`. Addon-supplied jobs run in the same unscoped worker context, so the addon boundary is a tenancy boundary the platform does not control.

**Phase 2 requirement:** every job must carry the tenant id and re-initialize tenancy inside the worker (stancl's `TenantAware` / queue tenancy bootstrapper). The isolation harness must run both tenants' jobs in the queue simultaneously and assert each writes only to its own database — this is the "tenant context lost inside queued jobs" failure mode from the brief and it currently applies to 6 of 7 jobs.

---

## 9. Unscoped lookups and query scoping

### 9.1 `withoutGlobalScope` — zero occurrences

Nothing deliberately bypasses the scope anywhere in `app/`, `Modules/`, `routes/`, or `resources/`. Isolation depends entirely on trait presence and non-console context.

### 9.2 Trait coverage — 25 of 56 models

**Models with the trait (25):** Appointment, Attendance, DutySchedule, Weekend, Branch, DatabaseBackup, Department, Designation, Holiday, Language, LeaveAssign, LeaveRequest, LeaveType, Notice, NoticeDepartment, PaySlip, SalaryGenerate, Setting, SupportTicket, UserDocumentRequest, plus module models Bulletin, UserDocumentType, Performance, Award, AwardType.

**Critical models without it:** `User`, `Role`, `ExpenseClaim`, `Notification` (module), `UserDocument`, `DocumentSetting`, `UserPersonalDocument`, `BrandSetting`, `DateFormat`, `Integration`, plus every model whose table lacks `company_id` (§5.4).

`User` — the authentication model — relies on an **opt-in** local scope (`app/Models/User.php:91-94`) applied at 28 call sites. Every `User` query that omits it is unscoped. `Role` has no scoping helper used anywhere: `app/Repositories/RoleRepository.php:18-51` queries roles with no company predicate at all.

### 9.3 Confirmed cross-tenant reads and writes under the current model

- **Timesheet IDOR (verified in full).** `app/Repositories/ReportRepository.php:537` takes `employee_id` straight from the request; `:556-578` builds `$this->userModel->select(...)->with(['attendances', 'approvedLeaves'])->where('id', $employeeId)->first()` with **no `companyBranchFilter()`**. Reachable at `GET /reports/monthly-timesheet` and `GET /reports/download` (`routes/report.php:11-12`), gated only by `PermissionCheck:monthly_timesheet_read`. Returns a month of attendance (times, IP, GPS, logs) plus leave reasons as a PDF for any employee id. Notably `:31`, `:212-214`, `:365`, and `:377` in the same file *do* apply the filter — the omission is an oversight, which is exactly why the opt-in model is untenable.
- **Cross-tenant attendance write.** `app/Traits/LogAttendance.php:45` — `User::find($request->user_id)` (unscoped), guarded only by a **branch** comparison at `:47`, not a company one. With `branch_id` defaulting to 1 everywhere, a user in one company passes the check for another company's branch-1 user. Reachable from web and API. Same weak guard at `app/Http/Controllers/Leave/LeaveRequestController.php:104`.
- **Branch switching is an unvalidated IDOR.** `app/Http/Controllers/BranchController.php:63-72` — `session(['session_branch_id' => $id])` with no ownership check, gated only by `branch_read`.
- **Notification read.** `Modules/Notification/app/Repositories/NotificationRepository.php:42-45` — bare `findOrFail($id)` on an untraited model, reachable at `GET /api/v1/notification/seen/{id}` with no receiver or company check.
- **Login form data leak.** `app/Http/Controllers/Auth/LoginController.php:15` — `User::select('name','email','password')->limit(4)->get()` renders four users' **name, email, and bcrypt hash** into the login page, unscoped, to anonymous visitors.
- Unscoped `findOrFail` on untraited models: `RoleRepository.php:113,118`; `ExpenseClaimRepository.php:55,75,106`; `StickyNoteRepository.php:54,62`; `TerminationRepository.php:67`; `ResignationRepository.php:60`; `PromotionRepository.php:81`; `Modules/EmployeeDocuments/Repositories/UserDocumentRepository.php:50,71,126,132,183,192,279,407`.

For traited models the repository pattern (`$this->model->findOrFail($id)`) **is** safe — the global scope applies and a foreign id yields a 404. The design works; its coverage does not. Database-per-tenant makes all of the above structurally impossible, which is the core argument for the chosen architecture.

---

## 10. Cache

`config/cache.php:106` sets one global prefix, `Str::slug(APP_NAME).'-cache-'`. `.env` sets `CACHE_STORE=database` — **a single shared `cache` table**, with `CACHE_PREFIX` commented out.

| Key | Location | Tenant-scoped? |
| --- | --- | --- |
| `base_settings` | `helpers.php:41-42` — **`rememberForever`** | ❌ Global |
| `brand_settings` | `helpers.php:48-49` — **`rememberForever`** | ❌ Global |
| `addon_settings` | `helpers.php:55` | ❌ Global |
| `integration_settings` | `helpers.php:62` | ❌ Global |
| `all_roles` | `app/Models/Role.php:20,23,26` | ❌ Global |
| `languages`, `frontendLanguages` | `LanguageDropdown.php:17`, `FrontendLanguageDropdown.php:15` — `rememberForever` | ❌ Global |
| `weekend_days` | `app/Repositories/ReportRepository.php:195` | ❌ Global |
| `google_fonts_list` | `BrandSettingController.php:55,65` | ❌ Global (external data — acceptable) |
| `settings_{companyId}_{branchId}` | `app/Observers/SettingObserver.php:30` | ✅ Scoped — **but nothing reads it** |
| `user_permissions_{id}`, `sidebar_menus_{id}`, `user_{id}_time_zone`, `user_attendance_{user_id}[_{date}]` | various | ⚠️ User-id keyed |

### 10.1 The settings cache bleed

This is the sharpest existing defect, and it is *caused by* the tenancy machinery rather than despite it:

```php
// app/Helpers/helpers.php:41-44
$cacheKey = 'base_settings';
$settings = Cache::rememberForever($cacheKey, function () {
    return Setting::pluck('value', 'key')->toArray();   // Setting HAS the global scope
});
```

`Setting` carries the trait, so the query is filtered to the current company — and the result is then stored under a **company-agnostic key, forever**. Whichever company triggers the first cache miss publishes its own currency symbol, date format, fiscal year, salary deduction basis, and policy text to every other company. `SettingObserver.php:25-32` computes the *correct* per-tenant key and forgets it — a key no reader ever uses — so saving a setting in one company does not invalidate the poisoned entry. This is the "cache keys without tenant prefix" failure mode from the brief, fully wired and waiting for a second tenant.

`weekend_days` (`ReportRepository.php:195`) has the same shape and feeds **payroll** absence math via `BasicPayrollRepository::updatePayslip()` → `DutyCalendarRepository::getAttendanceSummary()`. A Fri/Sat-weekend tenant and a Sat/Sun-weekend tenant would produce mutually corrupt absence counts.

**Phase 2 requirement:** the cache store is shared infrastructure even under database-per-tenant. Every key must carry a tenant prefix (stancl provides a cache bootstrapper that does this automatically — it must be enabled and verified, not assumed). User-id-keyed entries also need prefixing, since user ids restart at 1 in each tenant database and would otherwise collide.

---

## 11. Isolation test harness (gate before Phase 4)

This is the deliverable the brief prioritizes above all others. It provisions two tenants, A and B, with distinct data and asserts isolation. Findings above map to specific required tests:

| # | Assertion | Driven by finding |
| --- | --- | --- |
| 1 | Authenticated as A, request every resource by B's ids → 404, never 200 | §9.3 |
| 2 | Every report, export, and PDF run as A contains zero B records | §9.3 timesheet IDOR, §13 |
| 3 | Every queued job dispatched by A writes only to A's DB — **with both tenants' jobs in the queue simultaneously** | §8.2 |
| 4 | Every scheduled task run across all tenants keeps results separate | §8.1 |
| 5 | A's cached data is never served to B (same cached query as both) | §10.1 |
| 6 | A cannot read B's uploads, selfies, or payslips by URL or path traversal | §12 |
| 7 | Search/autocomplete never surfaces B's employees | §9.2 |
| 8 | Password reset for an email in both tenants resolves to the correct tenant | §14.3 |
| 9 | A session on A's subdomain is invalid on B's | §14.2 |
| 10 | A notification for A never reaches B's devices | §15 |
| 11 | Dashboard aggregates/counts are per tenant | §9 |
| 12 | **Run A then B in the same worker process; assert no context bleed** | §7.3, §8.2 |
| 13 | Suspend/deprovision A → B entirely unaffected | Phase 4 |

Test 12 deserves emphasis: §7.3 shows configuration is read once per process, so a long-lived worker is the most likely place for a leak to survive every other test.

---

## 12. Filesystem and storage

- **Two disks, no tenant separation.** `config/filesystems.php:31-61` — `local`, `public` (symlinked to `public/storage`), `s3`. The default is set at runtime from a global DB row (`AppServiceProvider.php:74`), and `integration_settings` has no `company_id` → **one S3 bucket and one credential set for the whole fleet**. Seeded default is `public`.
- **Paths are date-prefixed, never tenant-prefixed.** `FileUploadService.php:11,59-61,158-159` → `uploads/Y/m/d/{folder}/…`, filenames `time()`+`uniqid()`. `uniqid()` is microtime-derived and enumerable, not a CSPRNG.
- **Attendance selfies are world-readable.** `app/Traits/LogAttendance.php:315-321,745-752` writes to `uploads/Y/m/d/attendance/` on the `public` disk — served directly by the webserver with no controller, no auth, no signed URL. The same applies to personal documents (`UserRepository.php:341`), notice attachments (`NoticeRepository.php:41-57`), expense receipts, leave attachments, and support-ticket files.
- **`getFilePath()` is request-bound.** `helpers.php:96-125` rebuilds URLs as `request()->getSchemeAndHttpHost().parse_url($url, PHP_URL_PATH)` — in a queued mailable there is no request, so the host becomes `localhost`; in a web request it reflects the `Host` header into every asset URL. For `s3` it returns the **raw storage key**, not a signed URL.
- **PDF generation** (`app/Services/PdfService.php`) uses a single shared temp dir (`:34`) and sets `curlAllowUnsafeSslRequests = true` (`:117`) — enabled by both callers (`BasicPayrollRepository.php:307`, `ReportRepository.php:734`). Combined with `setBasePath(public_path())`, tenant-authored HTML reaching a PDF template is an SSRF / local-file-read primitive.
- **One genuinely good decision:** no payslip or export is ever persisted — `download()`/`stream()` render on the fly.

**Phase 2 requirement:** a per-tenant storage prefix or disk on a **private** disk, with all access through authorizing controllers or signed URLs. Selfies and payroll documents must not be publicly addressable.

---

## 13. Reports and exports

- **`maatwebsite/excel` is installed but entirely unused.** `app/Exports/` is empty; there are zero `Excel::`, `FromCollection`, or `FromQuery` usages. All table exports are **client-side DOM scraping** (`resources/views/components/table/export.blade.php:22-56`). Consequence: **there are no queued exports, so there is no queue-context export leak.** Recommend removing the unused dependency.
- **Two server-side generators, both PDF, both synchronous:**
  - Payslip — `BasicPayrollRepository.php:303-315` → `PaySlip::findOrFail($id)`; `PaySlip` uses the trait, so scoped in web context. ✅
  - Monthly timesheet — `ReportRepository.php:730-737` → `monthlyTimeSheet()`. ❌ Unscoped IDOR, §9.3.

---

## 14. Auth surface

### 14.1 Login ignores the host entirely

```php
// app/Http/Controllers/Auth/LoginController.php:23,38-39
$user = User::with([...])->where('email', $request->email)->first();   // global, unscoped
session()->put('session_branch_id', $user->branch_id);
session()->put('session_company_id', $user->company_id);
```

Company context is derived **from the user record**, not the hostname. Authenticating at one company's subdomain with another company's credentials succeeds and silently switches the session to the credential owner's company. Because `where('email')->first()` is global and unbacked by a unique index, two companies with the same employee email means only the lowest-id user can ever log in.

Logout (`app/Http/Controllers/DashboardController.php:48-53`) calls only `Auth::logout()` — no `session()->invalidate()`, so `session_company_id` survives into the next visitor's session on that browser.

### 14.2 Sessions and cookies

- `config/session.php:159` — `SESSION_DOMAIN` is env-driven, currently `null` → **host-only cookies**, which accidentally works in favour of subdomain tenancy. **Setting `SESSION_DOMAIN=.kafaatk.com` — the instinctive move when adding subdomains — would immediately make one session span every tenant.** This must be called out in the deploy runbook.
- `SESSION_DRIVER=file` with one shared session directory; `config/session.php:21` defaults to `database`. Cookie name is identical across tenants (`:130-133`).
- **No `config/sanctum.php` exists** — Sanctum runs on package defaults, stateful domains unconfigured.

### 14.3 API — every mobile request currently resolves to company 1

API routes are registered with the `api` middleware group (`Modules/ApiVersion1/app/Providers/RouteServiceProvider.php:26-36`), which has **no `StartSession`**. Therefore on every authenticated API request: `Session::has('session_company_id')` is false → subdomain lookup fails (seeded `subdomain` is NULL) → **`Company::first()`**.

**100% of mobile traffic is hard-pinned to company 1 regardless of which company the token belongs to.** For a company-2 user this simultaneously hides their own data and exposes company 1's. Meanwhile `getBranchId()` still reads `Auth::user()->branch_id`, so the two halves of the scope disagree.

Under the target architecture this resolves structurally — the API host determines the tenant database. It is recorded because it demonstrates that the current API has no working tenancy at all, and because §19 shows the mobile app currently points at the apex domain.

### 14.4 Tokens and reset

`personal_access_tokens`, `password_resets`, and `sessions` have no `company_id` (§5.4). Per-tenant databases give each its own table.

---

## 15. Notifications, mail, and broadcasting

- **No push infrastructure exists.** Exhaustive grep for `fcm|firebase|onesignal|twilio|whatsapp|otp` across `app/`, `Modules/`, `config/`, `database/` returns nothing. There is no device-token table. "Push" is the browser Notification API plus a PWA manifest flag. **This is fortunate — tenant-scoped FCM topics can be designed correctly from day one rather than retrofitted.**
- **Broadcasting has no channel authorization.** `routes/channels.php` contains only the commented-out scaffold example — **zero active `Broadcast::channel()` callbacks**. `Modules/Notification/app/Events/NotificationEvent.php:28-31` uses a **public** `Channel('user.'.$receiver_id)`, not `PrivateChannel`, carrying title, message, and payload. `app/Events/TodayActivity.php:17-20` broadcasts on a global `activities` channel with no company suffix. Pusher credentials are fleet-global (§7.3), and the app key is emitted to every browser (`resources/views/layouts/inc/scripts.blade.php:35,42`).
- **SMTP is global** (§7.3). Every tenant's mail leaves from one account and one From address, sharing sender reputation and DKIM domain.
- **Notification fan-out is unscoped** — `Modules/Notification/app/Services/NotificationService.php:62,67,70` uses `User::whereIn(...)` on an untraited model.
- **Channel naming is already tenant-aware** (`app/Models/User.php:406` → `user_{id}_company_{company_id}`) even though the Pusher app is not — a useful head start for Phase 2.

**Phase 2 requirement:** private channels with authorization callbacks, per-tenant broadcast credentials (or one app with strictly tenant-scoped, authorized channel names), and per-tenant mail configuration resolved per request.

---

## 16. Third-party calls, phone-home, and hardcoded defaults

### 16.1 Licensing phone-home — CORRECTED

> **This section previously stated there was no licensing phone-home. That was wrong.** The original search covered `app/`, `Modules/`, `config/`, `database/` and `routes/` but **not `vendor/`**. There is a full licensing, installer and kill-switch system, and it lives in a vendor package that impersonates the Symfony namespace. See §16.1a.

### 16.1a `vendor/symfony/handler` — impersonating package, installer, and kill switch

`composer.json:22` requires `symfony/handler ^2.2`. **No such Symfony package exists.** It is not on Packagist and cannot be resolved from any remote repository — it exists only in the committed `composer.lock` and `vendor/` tree. Its own manifest (`vendor/symfony/handler/composer.json`) has an empty `description`, empty `authors`, and requires **only `illuminate/*` packages** — a genuine Symfony component never depends on Laravel. It is a Laravel package wearing a trusted vendor's name.

It auto-registers via `extra.laravel.providers`, so it boots on every request.

**a) It shadows the application's own helper functions.** `vendor/composer/autoload_files.php` loads files in this order:

```
49: vendor/symfony/handler/src/helpers.php     <- loads FIRST
50: app/Helpers/helpers.php                     <- loads SECOND
```

Both files define `getCompanyId()`, `getBranchId()`, `hasPermission()`, `getUserPermission()`, `_trans()` and `isModuleActive()`, each guarded by `if (! function_exists(...))`. **The vendor definitions therefore win, and the versions in `app/Helpers/helpers.php` are dead code.**

This is the single most important implementation consequence in this audit: the fail-open tenant resolution documented in §3.4 is executing from `vendor/symfony/handler/src/helpers.php:127-145`, **not** from `app/Helpers/helpers.php:411-428`. Editing the application copy to make resolution fail closed would change nothing at runtime while looking correct in review.

**b) A hardcoded third-party API credential is committed.** `vendor/symfony/handler/src/Repositories/HandlerRepository.php:22` embeds a plaintext Envato API bearer token, used at `:31-33` to call `https://api.envato.com/v3/market/author/sale` with the customer's purchase code. The token belongs to the product author and ships to every customer of this product. It is not ours to rotate, but it must never be copied into any new file, log, or deployment artifact.

**c) A global kill switch.** `HandlerServiceProvider.php:40` pushes `Overseer` middleware onto the **entire `web` group**. `Overseer` (`src/Http/Middleware/Overseer.php:10-34`) compares two files whose paths are assembled by string concatenation, deliberately defeating a plain `grep`:

- `vendor/symfony/handler/tests/vertexed`
- `vendor/nwidart/laravel-modules/LICENSE.md`

If they do not match, **every non-`install*` request is redirected to the installer**. In the current working tree `tests/vertexed` is **absent**, so the gate is open and the application funnels to `/install`.

**d) An unauthenticated endpoint that drops the entire database.** The installer routes (`HandlerServiceProvider.php:94-117`) are registered under `/install` with the `web` middleware only — **no auth, no permission check, no demo guard**. Among them:

- `GET /install/installation-finished` → `HandlerRepository::handlerFinished()` (`:213-253`), which runs `SHOW TABLES` and `Schema::drop()` **on every table in the database**, then re-imports `hrm_regular.sql`.
- `POST /install/update-env` → `updateEnv()` (`:193-211`), which rewrites `.env` from request input, including `DB_*` credentials and `APP_KEY`.

This is strictly more dangerous than the `attendance-clear` route in §6, and under a shared-infrastructure SaaS it is reachable on every tenant hostname.

**Consequences for the conversion:**

1. Phase 2's fail-closed resolution work must target the **vendor** helper file (or remove the package's `files` autoload entry), not `app/Helpers/helpers.php`.
2. The `Overseer` middleware and the entire `/install` route group must be removed from the multi-tenant application. An installer that drops databases cannot coexist with hosted tenants.
3. `symfony/handler` blocks Composer entirely: any `composer require` fails to resolve because the package is absent from all remote repositories (verified). Installing `stancl/tenancy` requires resolving this first — see §22.
4. The package must be treated as untrusted third-party code in any security review, and its name should not be taken as evidence of Symfony provenance.

### 16.2 Outbound HTTP inventory

| Destination | Location | Notes |
| --- | --- | --- |
| `api.ipify.org` | `helpers.php:403` | Called per attendance event when `REMOTE_ADDR` is `127.0.0.1` — **which is the norm behind a reverse proxy without correct `TrustProxies`**. Synchronous, un-timeouted, inside the attendance `DB::transaction()`. An ipify outage blocks all clock-ins. |
| `maps.googleapis.com/geocode` | `helpers.php:362` | Per check-in/check-out; employee lat/lng sent under **one shared API key** billed to the operator |
| MaxMind / `Stevebauman\Location` | `helpers.php:356` | Fallback when no Maps key |
| `googleapis.com/webfonts` | `BrandSettingController.php:58` | Cached 1 day, global key |
| Google OAuth + Calendar | `GoogleOAuthController.php:76,294,385,391,508,564` | **One client and one shared refresh token fleet-wide** |
| Zoom OAuth + meetings | `ZoomOAuthController.php:83,153,232,457,569` | Same — one Zoom account for all tenants |
| `cdn.jsdelivr.net` (laravel-echo) | `scripts.blade.php:21` | Third-party CDN script, no SRI hash |

**No call is asynchronous, none has a timeout, none is per-tenant credentialed.** Phase 2 must make integration credentials per-tenant and move the geocode/ipify calls out of the attendance transaction.

### 16.3 Hardcoded defaults

| Value | Location |
| --- | --- |
| Timezone `'UTC'` (hardcoded, not env) | `config/app.php:72` |
| Timezone `'Asia/Dhaka'` fallback | `app/Console/Commands/AutoCheckOut.php:35` |
| Branch `1` fallback | `helpers.php:437` |
| `Company::first()` fallback | `helpers.php:422`, `AutoDatabaseBackup.php:38` |
| Temp password `'12345678'` for every new employee | `app/Repositories/UserRepository.php:250` |
| Currency `'$'` / `'USD'`, date `'d/m/Y'`, time `'h:i A'` | `hrm_regular.sql:1627-1638` (seed), read via poisoned global cache (§10.1) |
| Brand `'TrustedHRM'`, logo, favicon | `hrm_regular.sql:254-261`, `BrandSettingSeeder.php:113,125,161,185` |
| Vendor `'Onesttech'` in user-facing T&C | `SettingsSeeder.php:245`, `config/modules.php:261` |

**Currency must never be assumed uniform across tenants** (a failure mode named in the brief) — it currently resolves through `showAmount()` → `globalSetting('currency_symbol','base')`, i.e. the globally-cached key. Timezone resolves per **user** (`Auth::user()->time_zone`) or the global config, never per company; attendance is timezone-critical, so the tenant's configured timezone must become the authority with the user's as an override.

**Correction to an earlier draft finding:** `routes/channels.php` was initially reported as "completely empty". It in fact contains 18 lines of framework scaffold with the example callback commented out. The substance is unchanged — there are zero active channel authorization callbacks — but the accurate description is recorded here.

---

## 17. Direct answers to the brief's questions

**How many tables exist, and which are central vs tenant-scoped?**
62 tables. 9 new central tables must be created (`tenants`, `domains`, `plans`, `subscriptions`, `invoices`, `payments`, `webhook_events`, `super_admins`, `audit_logs`); `companies` migrates up into `tenants`; `countries` is static reference data best replicated per tenant; the remaining 60 are tenant-scoped, including per-tenant instances of `cache`, `jobs`, `failed_jobs`, `sessions`, and `migrations`. Full classification in §5.2.

**Is the schema clean enough for database-per-tenant, or is shared-DB forced?**
**Clean enough — comfortably.** The decisive evidence: 12 raw-SQL sites total, zero `DB::raw`/`whereRaw`, zero `withoutGlobalScope`, and **no query anywhere hardcodes a database name**. Connection-swapping will leave the overwhelming majority of existing queries correct by construction. The two costs are real but bounded: authoring a tenant baseline migration set (none exists — §3.5.2) and installing the package past the composer block (§3.5.1). Shared-DB was viable too, and was declined for the reasons in §4.

**Which modules will break hardest, and why?**

1. **`ApiVersion1`** — has no working tenancy at all today (§14.3). Every endpoint currently resolves to company 1 because the API middleware group has no session. Under the new model it must resolve tenancy from the host, and the mobile client must be pointed at tenant subdomains (§19). Highest blast radius: ~30 endpoints covering attendance, leave, payroll views, and the employee directory.
2. **`Notification`** — public broadcast channels with zero authorization callbacks, one fleet-wide Pusher app, an untraited model with an unauthenticated-by-id read endpoint, and unscoped `User::whereIn` fan-out (§15). Needs private channels, per-tenant credentials, and receiver checks.
3. **`SelfieBasedAttendance`** — writes biometric-adjacent employee face photos to a flat, world-readable public path (§12). Needs per-tenant private storage and signed URLs. Note the module's controller is an empty scaffold; all logic lives in the core `LogAttendance` trait, so the fix is in core.
4. **Addon system (`AddonService`)** — architecturally incompatible with SaaS: it accepts a ZIP, copies PHP into `Modules/`, and runs `module:migrate --force` against the database (§18). Must leave the tenant-facing UI entirely.
5. **Payroll (`BasicPayrollRepository`)** — not a module, but flagged because it consumes two globally-cached values (`weekend_days`, `salary_deduction_from`) that are currently cross-tenant poisoned (§10.1). Per the brief's constraint #6, no payroll calculation logic will be modified without explicit approval; the fix is confined to cache keying and per-tenant settings resolution.

**Revised effort estimate:** §20.

---

## 18. Conversion requirements that overlap known operational issues

Per your instruction, existing production security issues are **out of scope as a security assessment** and are being handled separately. Three of them are nonetheless *architectural blockers* for multi-tenancy, so they are recorded here strictly as conversion requirements:

1. **The addon/ZIP installer must be removed from the tenant-facing UI.** `AddonService` extracts an uploaded ZIP (`:113`), copies it into `Modules/` (`:261`), and executes `module:migrate --force` plus `exec()` calls built from the uploaded `install.json` (`:881,883`). Executing tenant-supplied PHP and running tenant-supplied migrations against a database is incompatible with a hosted multi-tenant platform regardless of how it is hardened. Addon installation becomes a super-admin/deploy-time operation only.
2. **Database backups must be per-tenant and must not live under the web root.** `DatabaseBackupController.php:35` and `AutoDatabaseBackup.php:49` both write to `public_path('database-backups')`. Under database-per-tenant, backups become per-tenant artifacts stored outside the document root — this is Phase 8's per-tenant backup requirement.
3. **The unauthenticated maintenance routes must not exist in a multi-tenant deployment.** `routes/web.php:232,238,245,252` expose `storage-link`, `optimize-clear`, `cache-clear`, and `attendance-clear` with no auth middleware; the last calls `Attendance::truncate()`, which bypasses global scopes by design. `cache-clear` would flush the shared cache for all tenants.

---

## 19. Flutter / mobile readiness

### 19.1 Current state

**The app has no tenant concept.** No occurrence of `company`, `tenant`, `workspace`, `subdomain`, or `organization` anywhere in `lib/`.

- **Base URL** — `lib/core/constants/app_constants.dart:5` is `static const String apiBaseUrl = 'https://kafaatk.com/api/v1'`. It has exactly **one consumer**: `lib/configs/api_configs.dart:13`, where it is frozen into a lazily-built Dio singleton. **Under the new architecture this points at the central domain, so every existing install would hit central rather than a tenant.** `ApiConfig.resetDio()` exists (`api_configs.dart:98`) and has **one occurrence in the codebase — its own definition**. It is never called.
  Because all 23 repositories route through `ApiConfig.getDio()`, **no repository needs to change** to support per-tenant hosts. This is the single most favourable property of the mobile codebase.
- **Offline attendance queue — the most serious mobile finding.** `lib/data/local/offline_attendance_storage.dart:13` and `offline_break_storage.dart:13` write plain JSON to fixed filenames (`offline_attendance_records.json`, `offline_break_records.json`) in the app documents directory. The queued record (`lib/core/models/offline/offline_attendance_record.dart:47-62`) contains id, action, timestamps, lat/lng, selfie path, and timezone — and **no `userId`, no `employeeId`, no tenant, no base URL, no token**. Identity is supplied at *sync* time by whatever bearer token is on disk. Logout never touches these files.
  Consequence: queued punches sync as whoever logs in next, carrying the original employee's GPS coordinates, selfie, and timestamps. This is **already a live cross-user defect on shared devices in the current single-tenant product**, and it becomes cross-tenant the moment a runtime base URL exists. Three triggers fire it automatically, and `splash_provider.dart:31-37` initializes the offline provider on cold start **before** the auth check.
- **Logout clears 4 of ~16 persisted keys.** `lib/core/providers/settings/settings_provider.dart:187-190` removes token, avatar, name, and email — duplicated at `:228-231` and `:442-445`. Survivors include the user's timezone and offset (which then mis-stamp the next user's punches via `attendance_timestamp_helper.dart:32-36`), nine keys written outside the `SharedPref` wrapper, all in-memory providers (mounted above `MaterialApp` and never rebuilt), scheduled local notifications, and the shared image cache. A more complete `AuthProvider.logout()` and a `ProfileProvider.clearProfile()` both exist and are **dead code**.
- **No Firebase at all** — confirmed across `pubspec.yaml`, `android/`, and `ios/`. Push is greenfield.
- **Branding is 100% hardcoded**; `GET /configuration` returns only date, timezone, and a greeting. An `assets/comapnay_logo/` directory exists containing only `.DS_Store` — abandoned intent.
- **Login is email + password only**; the response carries no company object, and `id`/`employeeId` are **discarded** rather than persisted — which is precisely why offline records cannot be owner-validated today.

### 19.2 Phase 7 design — company-QR gate

1. On launch, check local storage for a saved tenant. **If none, show the QR scanner — not the login form.**
2. User scans the company QR. **The QR encodes only the subdomain label** (e.g. `acme`). The app **pins the root domain `kafaatk.com`** and reconstructs `https://acme.kafaatk.com/api/v1` itself, rejecting anything that does not resolve under the pinned root. A forged or tampered QR therefore cannot redirect the app — or the user's credentials — to an attacker-controlled host.
3. Persist the tenant, call `ApiConfig.resetDio()`, then reveal the login form.
4. Later launches go straight to login. A **"switch company"** action clears the tenant **and** the offline queues, session, and cached state.
5. **Manual company-code entry** sits beneath the scanner for devices that cannot scan or have denied camera access.
6. The company QR is generated per tenant and downloadable from the super-admin panel and the tenant's own admin settings, so HR can print or share it. The app already ships unused `qr.webp` / `qr_home.webp` assets.

**Files that must change:** new tenant-gate/scanner screen and a `TenantStore`; `app_constants.dart` (root domain becomes the pinned constant, base URL derived); `api_configs.dart:13` (baseUrl from `TenantStore`; `resetDio()` on set/switch/logout); `splash_provider.dart` (gate on tenant-set, and move offline init **after** the auth check); login screen and `auth_provider.dart` (persist `id`/`employeeId`); `offline_attendance_storage.dart:13` and `offline_break_storage.dart:13` (filenames namespaced by tenant+user); both offline record models (add owner fields); both offline providers (refuse to sync records whose owner ≠ current session; make `initialize()` re-runnable); a unified `SessionManager` that both `settings_provider.logout()` and `auth_error_handler._clearSession()` delegate to. Add a QR-scanning dependency (e.g. `mobile_scanner`).

Also worth folding in: `SmartSyncService` / `OfflineSyncCoordinator` are **dead code** (referenced only by an example file) carrying the same identity flaw, and `offline_sync_coordinator.dart:97-112` *deletes* records on permanent failure — it must quarantine instead, or a tenancy fix would silently destroy attendance evidence. Existing installs will have unscoped queue files; ship a one-time migration that quarantines rather than silently adopting them.

**There is no `test/` directory**, so there is no regression net for any of this — a test harness must be created alongside.

---

## 20. Effort estimate

Revised after reading the code. Assumes one experienced Laravel developer plus one Flutter developer, working sequentially with the gates described in the brief. Ranges reflect genuine uncertainty, not padding.

| Phase | Days | Principal driver |
| --- | --- | --- |
| **0. Audit** | ✅ complete | This document |
| **1. Tenancy plumbing** | **12–18** | **Authoring the tenant baseline migration set from a 62-table dump is 7–10 days of it.** Package install past the composer block, tenant/domain models, central-vs-tenant route split, provisioning + teardown jobs make up the rest. |
| **2. De-globalize** | **10–15** | Per-request config bootstrapping (§7.3), tenant-aware jobs ×7 and scheduler fan-out (§8), cache prefixing (§10), per-tenant private storage (§12), broadcasting rework (§15) |
| **Isolation harness** | **8–12** | 13 assertion groups (§11), two-tenant fixtures, worker-context and simultaneous-queue tests. **This is the gate — do not compress it.** |
| **3. Onboarding** | **6–9** | Signup, subdomain validation + blocklist, provisioning integration, email verification, impersonation with audit log. Note §7.2's `creating` returning `false` when unauthenticated will bite here. |
| **4. Subscriptions** | **10–15** | Gateway-agnostic adapter, plans/limits, trial, **idempotent** webhooks, grace/dunning, suspend/reactivate, invoices. Widens if the chosen provider lacks native recurring billing. |
| **5. Limit enforcement** | **4–6** | Server-side enforcement at creation points plus bypass tests |
| **6. Super-admin panel** | **8–12** | Tenant list/search, plan changes, manual extension, revenue view, provisioning + failed-job visibility, QR generation |
| **7. Mobile** | **10–15** | QR gate, per-tenant offline queue namespacing, `SessionManager`, tenant FCM, branding — **plus building a test suite from zero** |
| **8. Infrastructure** | **6–10** | Wildcard DNS/TLS, fan-out migration runner with per-tenant failure reporting, per-tenant backups, restore drill, monitoring |
| **Total** | **≈74–112 days** | ~15–22 working weeks for one pair, excluding the separately-handled security work |

Two costs are easy to underestimate and are called out deliberately: the **migration baseline** in Phase 1 (there is no existing migration path, and the dump contains the schema defects in §5.7 that must be fixed rather than reproduced), and the **isolation harness**, which is the only artifact that actually proves the conversion is safe.

---

## 21. Out of scope

- **Existing production security vulnerabilities as a security assessment.** Handled separately at your direction. Where an issue is also a conversion blocker it appears in §18 as a requirement.
- **Payroll and payment calculation logic.** Per constraint #6, not modified without explicit approval. §17 notes the one place payroll intersects this work (globally-cached `weekend_days` and `salary_deduction_from`); the fix is confined to cache keying and settings resolution, not calculation.
- **Dependency upgrades.** `composer install`/`update` are blocked (§3.5.1); dependency changes are out of band.
- **Any Phase 1–8 production code.** Gated on approval of this document.

---

## 22. Blocker: installing any Composer package

`composer require stancl/tenancy` **cannot resolve**, independently of the `pre-install-cmd` guard. Verified with a dry run:

```
Problem 1
  - Root composer.json requires symfony/handler ^2.2, found symfony/handler[2.7.0]
    in the lock file but not in remote repositories
```

Because `symfony/handler` (§16.1a) exists only in the committed lock and vendor tree, Composer cannot rebuild a dependency graph that includes it. Any `require` aborts and reverts.

Three ways forward, in order of preference:

1. **Declare it as a local package.** Move `vendor/symfony/handler` to `packages/symfony-handler/` and add a `path` repository to `composer.json`. Composer can then resolve it, and the package becomes visibly first-party rather than masquerading as a vendor download. This is the honest fix and it makes the code reviewable.
2. **Replace it.** Its only load-bearing contribution to the running application is the helper functions, which already exist (unused) in `app/Helpers/helpers.php`. Removing the package's `files` autoload entry promotes the application's own copies, and the installer/kill-switch goes away with it — which the conversion requires anyway (§16.1a). This is the cleanest end state but must be sequenced carefully.
3. **Obtain a resolvable copy from the vendor.** If the product author publishes it on a private Satis/Packagist repository, add that repository. This preserves upstream updates.

Option 1 or 2 must be chosen before Phase 1 can complete. **This decision is yours** — it changes what the product depends on.

Note also that `require-dev` declares neither Pest nor PHPUnit and neither is present in `vendor/`, so the test suite cannot execute until dev dependencies are installed by the same mechanism.

## 23. Recommended next step

Approve or amend this audit. On approval, Phase 1 begins with the two items on its critical path:

1. Install `stancl/tenancy` past the composer block (`--no-scripts` + manual autoload/discover), documented for the deploy runbook.
2. Author the tenant baseline migration set from `hrm_regular.sql`, resolving the model↔table mismatches in §5.7 and dropping the `DEFAULT '1'` attributions in §5.5 rather than reproducing them.

Phase 1 will be delivered as small, reviewable commits with the diff and tests shown before Phase 2 begins.
