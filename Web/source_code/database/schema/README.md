# Tenant baseline schema (database-per-tenant)

Artifacts in this directory are **generated**. Do not hand-edit them —
change `scripts/build_tenant_schema.py` and regenerate.

| File | What it is |
| --- | --- |
| `tenant-baseline.sql` | DDL for one tenant database: **64 tables**, all FKs, no data |
| `tenant-baseline-seed.sql` | Reference + default config every new tenant needs. No demo employees. |

**Why not `tenant-schema.sql`?** Laravel's `migrate` command treats
`database/schema/{connection}-schema.sql` as a schema DUMP and loads it with the
`mysql` CLI when a connection's migration table is empty. Our tenant connection
is named `tenant`, so a file called `tenant-schema.sql` was silently adopted by
that convention: the first real tenant migration failed fleet-wide with
`sh: 1: mysql: not found` and migrated nothing. Renamed so the two cannot
collide.


## Regenerate

```bash
python3 scripts/build_tenant_schema.py \
  database/sql/hrm_regular.sql \
  database/schema/tenant-baseline.sql \
  database/schema/tenant-baseline-seed.sql
```

The source of truth remains `database/sql/hrm_regular.sql` (the original
single-tenant dump). The generator prints a report of every transformation.

## Validate

Loads both files into a throwaway MySQL 8 container and asserts integrity.
Local and disposable — it never touches a real database.

```bash
scripts/validate_tenant_schema.sh
```

It **prints** a verification report; apart from the two negative tests it does
not assert the numbers, so read them. Current correct values, measured from
`tenant-baseline.sql` on 2026-10-08:

| Figure | Value |
| --- | --- |
| tables | **64** |
| tables carrying `company_id` | **38** |
| FKs referencing `companies` | **38** |
| `FOREIGN KEY` clauses | **161** |

Plus `users_email_unique` present and enforcing, seed row counts, zero demo
employees, and two negative tests (bad FK rejected, duplicate email rejected).

> **Corrected 2026-10-08.** This section previously read "Asserts: 62 tables,
> 0 `company_id` columns, 0 FKs to `companies`, 123 FKs preserved." Those
> figures describe an **abandoned** design in which the company layer was
> stripped out of the tenant schema. That is not what the generator does —
> see "Keeps `company_id`" in the next section, which has always been the real
> behaviour. The two statements contradicted each other for some time; the
> numbers above are measured, not intended.

## What the generator changes, and why

1. **Keeps `company_id`.** Inside a tenant database every row is company 1, so
   the scope predicate is a tautology and the column carries no information —
   but it is deliberately retained. Removing it would mean editing ~40 call
   sites across core *and* the paid addon modules, and 10 addon migrations
   re-create it via `$table->foreignId('company_id')->constrained('companies')`,
   so any addon install or update would reintroduce it and break a stripped
   schema. Isolation comes from the database boundary, not this column.
   `branch_id` is likewise kept — branches are a real concept inside a tenant.
2. **Drops the SaaS-only columns from `companies`** — `company_uid`,
   `subdomain`, `is_subscription` — from both the table and the seed INSERT.
   Those move up to the central `tenants` record. The table itself is kept as
   the tenant's single-row company profile (name, logo, address, trade
   licence), which reports, payslips and branding read.
3. **Adds `UNIQUE(users.email)`.** The original schema has no unique index on
   email, because two companies sharing a database could legitimately share an
   address. With one database per tenant that is no longer true, so the
   constraint becomes both safe and desirable.
4. **Excludes demo data from the seed** — no demo employees, departments,
   designations, duty schedules, salary or attendance configurations.
5. **Blanks demo contact details** on the seeded branch (address, phone,
   email), keeping only `name='Head Office'`, `is_main=1`.
6. **Emits the seed in FK dependency order** rather than the dump's
   alphabetical order (which puts `role_wise_permissions` before `roles`).
   The seed therefore loads with `FOREIGN_KEY_CHECKS` **on**, making the load
   itself a referential-integrity test.

## Provisioning order

The provisioning job (Phase 1) must run these in order:

1. `CREATE DATABASE tenant_<id>`
2. Load `tenant-baseline.sql`
3. Load `tenant-baseline-seed.sql` — includes the `Head Office` branch (id 1), which
   `languages`, `weekends` and `leave_types` require via a `NOT NULL`
   `branch_id` foreign key
4. Insert the company profile row into `companies` from the signup data
5. Update branch 1 with the tenant's real address / phone / email
6. Create the first admin user

Steps 4–6 are tenant-specific and are **not** seeded here by design.

## Running migrations

**Never run a bare `php artisan migrate` in this application.** The module
service providers (nwidart/laravel-modules) auto-register each module's
migrations with the default migrator, and those are *tenant* migrations. Run
against the central connection they fail — `performances` references a `users`
table that only exists inside a tenant database — and they leave the central
schema half-built.

```bash
php artisan migrate:central        # central DB only, path-pinned
php artisan tenant:provision acme --admin-email=admin@acme.test
```

Tenant schemas are not built by the migrator at all; they come from the
baseline files in this directory.

## Test the full provisioning path

```bash
scripts/test_tenant_provisioning.sh
```

Spins up a disposable MySQL, runs the central migrations, provisions two
tenants, and asserts isolation plus fail-closed behaviour (rejects an invalid
identifier, refuses to re-provision over an existing database, leaves data
intact after a refusal).

> **Note, corrected 2026-10-08:** this previously said the committed `vendor/`
> ships no test framework. It does — `vendor/bin/phpunit` is present and
> `composer test` works. There are 9 test classes under `tests/`. The shell
> script above is still useful because it exercises a real MySQL container,
> which the PHPUnit suite (sqlite `:memory:`) cannot.

## Verify the whole tenancy stack

```bash
scripts/test_tenancy_stack.sh
```

Runs the central migrations, creates two tenants through the real
`stancl/tenancy` pipeline (`Tenant::create()` → `CreateDatabase` →
`BuildTenantDatabase`), then asserts connection swapping, cross-tenant data
isolation, cache isolation, that central models stay pinned to the central
connection while a tenant is active, and that the central database contains no
tenant business data.

## Cache isolation without Redis

`stancl/tenancy` v3 separates tenants' cache entries using **cache tags**, which
require a taggable store. Laravel's `database` and `file` stores are not taggable
— only `redis`, `memcached`, `apc` and `array` are — so the stock
`CacheTenancyBootstrapper` throws `This cache store does not support tagging` on
the first tenant-context cache call under the `database` store this app ships.

Rather than take on Redis, the stock bootstrapper is replaced with
[`App\Tenancy\PrefixCacheTenancyBootstrapper`](../../app/Tenancy/PrefixCacheTenancyBootstrapper.php),
which scopes the cache by **key prefix** instead. Prefixing works on every store
and needs no new infrastructure.

This is what fixes the sharpest live defect in `docs/tenancy-audit.md` §10.1:
`globalSetting()` caches company-scoped rows under the process-wide keys
`base_settings` and `brand_settings` with `rememberForever()`, so whichever
tenant warms the cache first publishes its currency, date format, branding and
policy text to every other tenant. Those keys now become
`<prefix>tenant_<id>_base_settings`, and the collision disappears without
touching a single call site.

`scripts/test_tenancy_stack.sh` runs on `CACHE_STORE=database` deliberately, so
the isolation assertions exercise the real production store. The cache store is
shared infrastructure even under database-per-tenant, so this bootstrapper is
required regardless of the database boundary.

## Known follow-ups

These are pre-existing defects in the original schema that the audit
(`docs/tenancy-audit.md` §5.7) flagged. They are **reproduced as-is** by the
generator and still need fixing:

- `notice_departments` has no `branch_id`, but the `NoticeDepartment` model
  used `CompanyBranchTrait` — that trait is retired inside a tenant DB, so the
  model needs updating.
- `roles` has no `branch_id`, but `Role::scopeBranch()` filters on it.
- `users.status_id` is referenced in code; the column is `status`.
- `Setting::$fillable` lists `name`; the column is `key`.
- `users.branch_id` still carries `DEFAULT '1'` — harmless now, but it should
  become explicit rather than defaulted.
