# 01 — Tenancy architecture

Library: **stancl/tenancy v3**, database-per-tenant. Config in
[config/tenancy.php](../../Web/source_code/config/tenancy.php) and
[config/tenancy_domains.php](../../Web/source_code/config/tenancy_domains.php).

## The central idea

```
tenant id  ===  subdomain label  ===  database suffix
   acme          acme.kafaatk.com          tenant_acme
```

`'id_generator' => null` and `'prefix' => 'tenant_'`. The id is supplied by the
caller at signup, never generated. The payoff is that a tenant is identifiable
in a backup filename, a slow query log and a `SHOW DATABASES` without a lookup
table. The cost is that the subdomain can never change without renaming a
database.

### The `Tenant` model's three method overrides

[app/Models/Central/Tenant.php](../../Web/source_code/app/Models/Central/Tenant.php)
overrides `getIncrementing()`, `shouldGenerateId()` and `getKeyType()` as
**methods**. This looks redundant next to `protected $keyType = 'string'`. It
is not, and the comment in the file explains why:

> stancl's `GeneratesIds` trait defines `getIncrementing()` as a method
> returning `! app()->bound(UniqueIdentifierGenerator::class)`, and a method
> always beats an inherited property. With `id_generator => null` nothing binds
> that contract, so the trait reports incrementing = true; Eloquent then treats
> the string key as an auto-increment column and overwrites it with
> `lastInsertId()` after INSERT — which is 0 for a string primary key.

Symptom if you "tidy" these away: **every tenant becomes id `0` and database
`tenant_0`**, silently, and the second signup collides with the first. Leave
them alone.

## Central vs tenant data

The central database holds only *who a tenant is and what state their account
is in*: `tenants`, `domains`, `plans`, `subscriptions`, `invoices`,
`super_admins`, and platform settings. **No employee, attendance, leave or
payroll data is ever in central.** If you find yourself adding such a column
there, something has gone wrong.

`Tenant::getCustomColumns()` lists the attributes stored as real indexed
columns (`id`, `name`, `status`, `timezone`, `currency`,
`provisioning_status`, `provisioned_at`, `archived_at`). Everything else passed
to `Tenant::create()` lands in the `data` JSON blob.

That matters because signup passes `admin_password` through `Tenant::create()`
so the provisioning job can use it — which would write a **plaintext password
into central**. `BuildTenantDatabase::scrubSignupSecrets()` removes
`admin_password`, `admin_name` and `phone` from `data` immediately afterwards.
Do not add a new signup secret without extending that scrub list.

## Tenant states

`pending → active → suspended → archived` (constants on the model).

`isUsable()` is true for `pending` and `active` only. **Suspended and archived
tenants keep every byte of their data** — only access is withdrawn. Archival
goes through `App\Services\Tenancy\TenantArchiver`, which must never be given a
`DROP`/`DELETE` path: statutory retention for employment and payroll records is
the reason, and `TenantDeleted` is deliberately wired to **no listeners**.

## Bootstrappers — what gets swapped per request

From `config/tenancy.php`:

| Bootstrapper | Why |
| --- | --- |
| `DatabaseTenancyBootstrapper` (stancl) | Swaps the default connection to `tenant_<id>` |
| **`App\Tenancy\PrefixCacheTenancyBootstrapper`** | Replaces stancl's. The stock one isolates tenants with cache **tags**, which needs a taggable store; this deployment uses `database`, which is not taggable, so the stock class throws on the first tenant-context cache call. Ours prefixes keys instead — same isolation, any store. |
| `FilesystemTenancyBootstrapper` (stancl) | Suffixes `storage_path()` and the listed disks per tenant |
| `QueueTenancyBootstrapper` (stancl) | Carries tenant context inside each job payload, so one worker safely drains many tenants' jobs |
| **`App\Tenancy\IntegrationConfigTenancyBootstrapper`** | Per-tenant mail/S3/Pusher credentials. **Must stay after the database bootstrapper** — it reads `integration_settings` from the tenant's own database. |

## Request flow and the middleware groups

[bootstrap/app.php](../../Web/source_code/bootstrap/app.php) registers routes in
a `then:` closure because the host constraint differs per group:

```php
// central hosts get an explicit domain constraint
foreach (config('tenancy.central_domains', []) as $centralDomain) {
    Route::middleware(['web', 'central'])->domain($centralDomain)
         ->group(base_path('routes/central.php'));
}

// tenant route files get NO domain constraint — any host that is not central
foreach ($tenantRouteFiles as $routeFile) {
    Route::middleware(['web', 'tenant'])->group($routeFile);
}
```

The `tenant` group, in order:

1. `InitializeTenancyByDomain` — resolve the tenant from the host
2. `PreventAccessFromCentralDomains` — reject tenant routes on the apex
3. `EnsureTenantContext` — belt and braces: refuse to proceed with no tenant
4. `EnsureTenantIsActive` — subscription enforcement (see [04](04-billing-subscriptions.md))
5. `Localization` — tenant-only, because it reads a table that only exists in a
   tenant database

The `central` group is just `CentralGuard`, which pins the default auth guard to
`super_admin` for the whole apex. Without it, any `Auth::check()` on a central
route resolves against a tenant `users` table that does not exist there.

There is also a **global backstop** appended to `web`:
`RequireTenancyOnTenantHost`. It catches route files that were registered with a
bare `web` group and no tenancy. Ordering is why this is on `web` and not
`tenant` — `web` expands first.

### Unknown subdomain → 404, not 500

stancl throws `TenantCouldNotBeIdentifiedOnDomainException`, whose default
rendering is a raw 500 reading "Tenant could not be identified on domain X".
That leaks that this is a multi-tenant platform and tells a confused employee
nothing. `withExceptions` renders a branded
`errors.workspace-not-found` **404** instead. Fail-closed behaviour is
unchanged — nothing is resolved and nothing is served.

## Two layers of multi-tenancy

Inside every tenant database the vendor's own `company_id` / `branch_id`
scoping is still present — `CompanyBranchTrait`, `CompanyBranchScope`, and
~115 references through the baseline schema.

This is deliberate. Removing it would have meant rewriting the vendor's models,
repositories and queries wholesale, and it would be re-broken by every vendor
update. In practice each tenant has exactly one company and one branch, created
at provisioning.

**The trap:** `CompanyBranchTrait` disables itself in console context
(`runningInConsole()`), so commands and queued jobs see *unscoped* data within
the tenant database. That is fine with one company per tenant, but any
command you write must not assume the scope is applied. Be explicit.

## Console and queue context

Nothing in a console command or a job is in tenant context unless you put it
there.

- Scheduled work that touches tenant data runs under `tenants:run-each`, which
  loops tenants and initialises tenancy for each. See
  [routes/console.php](../../Web/source_code/routes/console.php) — the rule is
  stated at the top of that file and it is the single most important convention
  in the scheduler.
- Queued jobs carry tenant context in the payload automatically
  (`QueueTenancyBootstrapper`). `scripts/verify_jobs.php` proves it by queueing
  two tenants' jobs simultaneously and asserting each writes only to its own
  database.

## Session isolation

`SESSION_DOMAIN` **must stay empty**. Setting `.kafaatk.com` — the instinctive
move when you add subdomains — scopes one session cookie across the apex and
every tenant host: one login would authenticate you into every workspace.
Host-only cookies are the entire tenant session boundary. This is asserted in
the compose file comments and repeated in [09](09-known-issues-and-traps.md)
because it is a one-character change that silently removes tenant isolation.

## A caveat on `central_domains`

`config/tenancy.php` builds `central_domains` from `env()` rather than reading
`config/tenancy_domains.php`, because Laravel loads config files alphabetically
and a cross-`config()` call would silently return empty. Both files derive from
`TENANCY_ROOT_DOMAIN` independently.

The comment there claims a test named `central domains stay in sync` guards the
drift. **That test does not exist** — see [09](09-known-issues-and-traps.md#documentation-that-was-wrong).
Writing it is a small, worthwhile first task.
