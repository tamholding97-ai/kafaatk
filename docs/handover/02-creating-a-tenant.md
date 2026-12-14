# 02 — Creating a tenant

## Use signup. Not the CLI.

There are two ways to bring a tenant into existence and **they do not do the
same thing.**

| | Public signup (`POST /signup`) | `php artisan tenant:provision <id>` |
| --- | --- | --- |
| `tenant_<id>` database, schema + seed | yes | yes |
| Company profile, branch, first admin | yes | yes |
| Row in central `tenants` | **yes** | **no** |
| Row in central `domains` | **yes** | **no** |
| Traefik router + TLS certificate | **yes** | **no** |
| Subscription / trial | **yes** | **no** |

`tenant:provision` builds a **database only**. Nothing resolves
`<id>.kafaatk.com` to it, so the result is a complete, correct, totally
unreachable tenant. It exists for schema work and for the test harnesses, not
for onboarding.

**The operator panel cannot create tenants either.** `Tenant::create()` has
exactly one production call site —
[TenantSignupController.php:46](../../Web/source_code/app/Http/Controllers/Central/TenantSignupController.php).
To onboard a customer today you complete the public signup form on their
behalf, or POST to the signup endpoint. Adding an operator-side create is a
reasonable piece of future work; just be aware it does not exist now.

## What signup does, in order

[`TenantSignupController::store()`](../../Web/source_code/app/Http/Controllers/Central/TenantSignupController.php)

1. **Validate** (`TenantSignupRequest`), including `AvailableSubdomain` and a
   uniqueness check against existing tenants.
2. **`Tenant::create()`** — writes the central row and fires stancl's
   `TenantCreated` pipeline:
   `CreateDatabase` → `App\Jobs\Tenancy\BuildTenantDatabase`.
   The job declares `shouldBeQueued(false)`, so it runs **synchronously**. That
   is why the controller can report a real outcome instead of "we'll email you".
3. **Attach the domain** — `<label>.kafaatk.com` in central `domains`.
   If this throws, the tenant is marked `provisioning_status = failed` rather
   than left looking healthy but unreachable.
4. **`publishRoutes()`** — runs `tenants:sync-routes` so Traefik learns the
   hostname. Best-effort; the hourly reconciler repairs a miss.
5. **`startTrial()`** — places the tenant on the configured default plan.
   Best-effort by design.
6. **Respond** `201` with a checkout URL, or `202` if
   `provisioning_status !== 'completed'`.

### Why signup is not in a transaction

Deliberate, and the comment in the controller explains it:

> Creating the Tenant fires stancl's `TenantCreated` pipeline, which issues
> `CREATE DATABASE`. DDL causes an **implicit commit** in MySQL, so an
> enclosing transaction is silently ended mid-flight and the later commit fails
> with "There is no active transaction" — the tenant is fully built while the
> caller is told signup failed.

Consistency is maintained forwards instead: each step either succeeds or marks
the tenant failed. Do not "fix" this by wrapping it in `DB::transaction()`.

### Why `publishRoutes()` is in the controller, not the job

`BuildTenantDatabase` runs *inside* `Tenant::create()`, before the caller has
attached a domain. A sync from there produces a router set that silently omits
the tenant that triggered it. The observable symptom was a workspace that
provisioned perfectly and then **failed its TLS handshake**, because Traefik
had no router for the host and so never requested a certificate.

### Why billing failures do not fail signup

`startTrial()` swallows its errors and logs a warning. The reasoning, from the
code: *the customer's workspace exists and is theirs; a subscription row is our
bookkeeping.* A missing plan produces a tenant with no subscription, which an
operator can fix from the panel. Check the logs for
`Signup created a tenant with no subscription` if a customer appears unbilled.

## What `TenantProvisioner` does

[app/Services/Tenancy/TenantProvisioner.php](../../Web/source_code/app/Services/Tenancy/TenantProvisioner.php)

1. `assertValidId()` — the id is interpolated into `CREATE DATABASE tenant_<id>`
   and **database names cannot be bound as parameters**, so this is a security
   boundary, not a tidiness check.
2. Read `tenant-baseline.sql` and `tenant-baseline-seed.sql`.
3. `CREATE DATABASE`, open a connection, `assertEmpty()` — refuses to provision
   over an existing database.
4. Load schema, then seed.
5. Generate an admin password if none was supplied (`Str::password(16)`).
6. `writeCompanyProfile()` → `updateMainBranch()` → `applyCompanyBranding()` →
   `createFirstAdmin()`.

**On failure the half-built database is left in place on purpose.** Dropping it
would be an automatic destructive action, and the failure needs to be
inspectable. An operator decides what happens next.

## The admin-usability trap

This is the single most common "the customer can't log in" cause, and it does
not look like what it is.

Creating a row in `users` is **not** enough to produce an admin who can use the
workspace. The vendor's app expects a set of supporting rows, and without them
login fails or the dashboard explodes — in a way that reads to the customer as
a wrong password.

`TenantProvisioner::makeAdminUsable()` writes into **seven** tables:

| Table | Why the admin needs it |
| --- | --- |
| `users` | the account itself |
| `roles` | the role it is attached to |
| `duty_schedules` | a default shift; without one, attendance screens fail |
| `user_duty_schedules` | binds the admin to that shift |
| `attendance_configurations` | per-user attendance settings |
| `user_wise_permissions` | the flat permission list `hasPermission()` reads |
| `role_wise_permissions` | role-level permissions |
| `weekends` | weekend definition the schedule depends on |

Note the default shift is written in **UTC**, converted from 09:00–17:00 in the
tenant's timezone. Writing 09:00 literally would give every non-UTC tenant a
shift that starts at the wrong time of day.

**If a customer's admin cannot log in, run this first:**

```bash
docker exec hrm_web php artisan tenants:repair-admins --dry-run
docker exec hrm_web php artisan tenants:repair-admins            # then for real
```

It adds whatever is missing, for every tenant, idempotently.

## The schema

There are **no migrations for the core app.** `database/migrations/` is empty.
A tenant database is built from a generated baseline:

- `database/schema/tenant-baseline.sql` — **64 tables**, all FKs, no data
- `database/schema/tenant-baseline-seed.sql` — reference data and defaults

Generated from the vendor's original dump by
`scripts/build_tenant_schema.py`. **Do not hand-edit the baseline** — change
the generator and regenerate:

```bash
python3 scripts/build_tenant_schema.py \
  database/sql/hrm_regular.sql \
  database/schema/tenant-baseline.sql \
  database/schema/tenant-baseline-seed.sql

scripts/validate_tenant_schema.sh      # loads both into a throwaway MySQL 8
```

`database/schema/README.md` documents what the generator changes and why.
Read it before regenerating — in particular, `company_id` is **kept**
deliberately (see [01](01-tenancy-architecture.md#two-layers-of-multi-tenancy)).

### Never run a bare `php artisan migrate`

Module service providers auto-register each module's migrations with the default
migrator, and those are *tenant* migrations. Against the central connection they
fail and leave the central schema half-built. Use:

```bash
php artisan migrate:central      # central only, path-pinned
php artisan tenants:migrate-all  # every tenant, failures isolated
```

## Choosing a subdomain

Rules live in [config/tenancy_domains.php](../../Web/source_code/config/tenancy_domains.php)
and are enforced by `App\Rules\AvailableSubdomain`:

- pattern `/^[a-z][a-z0-9_]{1,39}$/` — lowercase, starts with a letter
- **115 reserved labels** plus 3 regex patterns (punycode, `www2`/`api3`-style
  numbered variants, underscore-prefixed)
- the rule does **not** check uniqueness — that is a separate DB-backed check
  in the signup flow, so the rule stays usable with no central connection

> ⚠️ **The pattern allows underscores, which are illegal in DNS hostnames**
> (RFC 1123). `acme_corp` passes validation, gets a database and a Traefik
> rule, and then Let's Encrypt refuses the certificate. No current tenant has
> one. See [09](09-known-issues-and-traps.md).

## Verifying a new tenant end to end

```bash
# 1. central rows exist
docker exec hrm_web php artisan tinker --execute \
  "echo App\Models\Central\Tenant::find('acme')?->primaryDomain();"

# 2. the hostname is published to Traefik
grep acme /srv/tawseel-shared/traefik/dynamic/hrm-tenants.yml

# 3. it serves over TLS
curl -sS -o /dev/null -w '%{http_code}\n' https://acme.kafaatk.com/login

# 4. the admin can actually use it
docker exec hrm_web php artisan tenants:repair-admins --dry-run
```
