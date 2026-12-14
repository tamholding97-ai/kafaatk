# Tenant migrations

Incremental schema changes applied to **every tenant database**, on top of the
generated baseline in `database/schema/`.

The baseline is not built by the migrator — it is a generated SQL file (see
`database/schema/README.md`). Everything here is what changes *after* a tenant
has been provisioned.

## Rules

1. **Never put a central migration here.** Central tables (tenants, domains,
   plans, subscriptions, invoices, super_admins, audit_logs) live in
   `database/migrations/` and run via `php artisan migrate:central`.
2. **Additive first.** A migration runs against N live customer databases; a
   destructive change that fails halfway leaves the fleet in mixed states. Add
   columns nullable, backfill separately, drop in a later release.
3. **Never drop or truncate tenant data** without an explicit, separately
   approved plan — this schema holds employment, attendance and payroll records
   with statutory retention obligations.

## Applying

```bash
php artisan tenants:migrate-all --dry-run   # which tenants have pending work
php artisan tenants:migrate-all             # apply, isolating per-tenant failures
php artisan tenants:migrate-all --tenant=acme
```

`tenants:migrate-all` deliberately **continues past a failing tenant** and exits
non-zero listing every failure. Stopping at the first error is what produces a
half-migrated fleet nobody can enumerate.
