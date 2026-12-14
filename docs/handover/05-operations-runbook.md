# 05 — Operations runbook

Everything here runs **inside the web container**:

```bash
ssh -i ~/.ssh/tawseel/deploy_ed25519 deploy@147.93.56.103
docker exec hrm_web php artisan <command>
```

Most commands take `--dry-run`. Use it. These act on every customer at once.

---

## Common tasks

### A customer's admin cannot log in

Almost always missing supporting rows, not a bad password. See
[02](02-creating-a-tenant.md#the-admin-usability-trap).

```bash
docker exec hrm_web php artisan tenants:repair-admins --dry-run
docker exec hrm_web php artisan tenants:repair-admins
```

> This command logs a `Database connection [tenant] not configured` stack trace
> **after** it finishes, while still exiting 0 and reporting correct results.
> It is benign — see
> [09](09-known-issues-and-traps.md#a-fleet-command-logs-database-connection-tenant-not-configured).
> Verified 2026-10-08: all 11 tenants reported "nothing to repair".

### A subdomain shows 404 or fails TLS

Follow the ordered checklist in
[03](03-subdomains-routing-tls.md#when-a-subdomain-does-not-work). First move is
almost always:

```bash
docker exec hrm_web php artisan tenants:sync-routes
```

### Onboard a new customer

Use the signup flow, not the CLI — see [02](02-creating-a-tenant.md). The CLI
builds a database nothing can reach.

### A payment failed

```bash
docker exec hrm_web php artisan billing:charge-due --dry-run --tenant=<id>
```
Then look at `/admin/ui/webhooks` in the operator panel. Replay if a webhook was
missed. Remember `mark-paid` does **not** reactivate — see [04](04-billing-subscriptions.md).

### Check the platform is healthy

```bash
docker exec hrm_web php artisan platform:health
```
Exits non-zero when unhealthy, so an external uptime probe can watch it.

**Baseline, VERIFIED 2026-10-08** — know what "normal" looks like before you
start chasing things:

```
ok       Backups       24 dumps, newest 13h old
ok       Queue         1 job(s), none due yet          <- the parked deferred-optimize job
ok       Failed jobs   none
ok       Disk          22% used, 74.5 GB free
ok       Provisioning  all workspaces provisioned
ok       Billing       1 past due, 8 suspended         <- expected, see 05 tenant inventory
ok       Payments      test mode                       <- NOT live, see 04
PROBLEM  Mail          not configured - signup, invoice and dunning mail is discarded
ok       Push          project kafaat-hrm
```

The single standing problem is **mail**, and it is a real one: no customer
receives a signup confirmation, an invoice or a dunning notice. See the go-live
checklist in [04](04-billing-subscriptions.md#billing-is-not-live-yet).

The `Queue: 1 job` line is the parked `deferred-optimize` job and is correct.
If that count climbs, something is enqueueing work the worker is not taking.

### Employee stuck on "break" with a locked mobile screen

The hourly `app:close-stale-attendance` sweep should clear it within the hour.
To force it:

```bash
docker exec hrm_web php artisan tenants:run-each app:close-stale-attendance --skip-inactive
```

---

## Command reference

### Tenant fleet

| Command | Notes |
| --- | --- |
| `tenants:run-each <cmd>` | Run any artisan command once per tenant, in that tenant's context, isolating failures. **Every scheduled task that touches tenant data goes through this.** `--skip-inactive` skips suspended/archived. |
| `tenants:migrate-all` | `--tenant=*`, `--pretend`, `--dry-run`, `--step`. Per-tenant failures isolated and reported. |
| `tenants:repair-admins` | `[tenant...]`, `--dry-run`. Adds missing duty schedule, attendance config and permissions. |
| `tenants:sync-routes` | `--path=`, `--dry-run`. Writes the Traefik router file. See [03](03-subdomains-routing-tls.md). |
| `tenants:backup` | `--tenant=*`, `--keep=14`. Writes to `storage/app/backups/` at 0600. |
| `tenants:restore-drill <tenant>` | `--keep`. Restores a backup into a scratch database and verifies it against the live one. **This is the only thing that proves a backup is restorable.** |
| `tenant:provision <id>` | Database only — no central rows, no route. See [02](02-creating-a-tenant.md). |

### Central / platform

| Command | Notes |
| --- | --- |
| `migrate:central` | `--pretend`, `--force`. Central DB only, path-pinned. **Use this, never bare `migrate`.** |
| `central:seed-plans` | `--force` to overwrite existing prices/limits. |
| `super-admin:create <email>` | `--name=`, `--role=owner\|admin\|support\|billing`, `--password=` (generated and shown once if omitted). |
| `platform:health` | `--notify`, `--quiet-when-healthy`. Non-zero exit when unhealthy. |
| `billing:charge-due` | `--dry-run`, `--tenant=`. |
| `billing:sweep` | `--dry-run`. |
| `db:backup` | Single-database backup. |

### Vendor commands (run per tenant)

`app:auto-check-out`, `app:close-stale-attendance`, `app:user-status-check`,
`addon:install`.

> 🚫 **`app:auto-database-backup` — never use.**
> It writes the dump to `public_path('database-backups')`, i.e. **inside the web
> root**: a downloadable copy of a customer's entire database at a guessable
> URL. It is unscheduled and must stay that way. `tenants:backup` is the
> replacement.

---

## The schedule

Defined in [routes/console.php](../../Web/source_code/routes/console.php),
driven by `hrm_scheduler`. **If that container is down, none of this runs.**

| When | Task | Scope |
| --- | --- | --- |
| every minute | `queue:work --queue=import --stop-when-empty` | global |
| every 15 min | `platform:health --notify --quiet-when-healthy` | global |
| hourly | `tenants:run-each app:close-stale-attendance` | per tenant |
| hourly | `tenants:sync-routes` | global |
| every 6 h | `tenants:run-each app:user-status-check` | per tenant |
| 00:00 | `tenants:run-each app:auto-check-out` | per tenant |
| 01:00 | `tenants:backup --keep=14` | global |
| 02:00 | `billing:charge-due` | global |
| 03:00 | `billing:sweep` | global |

Two orderings are deliberate: **backup → charge → sweep** (see
[04](04-billing-subscriptions.md)), and everything touching employee data runs
under `tenants:run-each` so one bad row cannot abort the batch for every tenant
after it.

### The default queue worker

`routes/console.php` has the default-queue worker **commented out**, on the
assumption that a long-running worker handles it. In this deployment that is
the `hrm_queue` container, which runs:

```
php artisan queue:work --sleep=3 --tries=3 --timeout=90
```

with no `--queue`, i.e. the `default` queue only. **Verify this container is
alive before concluding that provisioning or notifications are broken:**

```bash
docker ps --filter name=hrm_queue
docker logs hrm_queue --tail 50
```

> `deferred-optimize` is a parked queue that is deliberately **never worked**.
> Draining it OOM-loops the worker. See [06](06-deployment.md).

---

## Backup and restore

Nightly `tenants:backup --keep=14` dumps the central database and every tenant
database to `storage/app/backups/`, mode 0600, nothing serves it.

> ⚠️ **The dumps sit on the same disk as the databases they came from.**
> That covers a bad migration, a wrong `DELETE` and a dropped table. It does
> **not** cover losing the volume or the host. Getting backups off the box is
> outstanding work and is the single largest gap in the platform's resilience.

Prove a backup actually restores — this is the only check that means anything:

```bash
docker exec hrm_web php artisan tenants:restore-drill <tenant-id>
```

It restores into a scratch database and verifies against the live one. Run it
on a schedule you trust, not just when you are worried.

---

## Tenant inventory

**VERIFIED 2026-10-08** — 11 tenants:

| Tenant | Subscription | Created |
| --- | --- | --- |
| `pilot` | suspended | 2026-07-31 |
| `kafaatdemo` | suspended | 2026-07-31 |
| `dem` | suspended | 2026-07-31 |
| `flowtest` | suspended | 2026-07-31 |
| `testt` | suspended | 2026-07-31 |
| `tam` | suspended | 2026-08-01 |
| `paytest7047` | suspended | 2026-08-01 |
| `paycust7477` | **active** | 2026-08-01 |
| `treandlyone` | **active** | 2026-08-03 |
| `waslnke` | **past_due** | 2026-08-04 |
| `tamholding` | suspended | 2026-09-02 |

### ⚠️ `tamholding` is two migrations behind the fleet

**VERIFIED 2026-10-08** — `tenants:migrate-all --dry-run` reports 10 tenants at
0 pending and `tamholding` at **2 pending**:

```
2026_08_05_000010_create_user_devices_table
2026_08_06_000010_create_notification_preferences_table
```

`tamholding` was provisioned on 2026-09-02, after those module migrations were
added, and never had them applied — so its schema is behind the others and
push-notification features that depend on those tables will not work there.

This is the exact failure mode `tenants:migrate-all` exists to catch, and
nothing runs it on a schedule. Fix, then consider scheduling it:

```bash
docker exec hrm_web php artisan tenants:migrate-all --dry-run           # confirm
docker exec hrm_web php artisan tenants:migrate-all --tenant=tamholding # apply
```

> Provisioning builds a tenant from the **baseline**, which does not include
> module migrations added later. Any tenant created after a module migration
> lands needs `tenants:migrate-all`. Add it to the onboarding routine.

At least six are obviously build-time test artifacts. **Outstanding task:**
confirm with the business which are real customers, then archive the rest.
Each one currently consumes a Let's Encrypt certificate, a nightly backup and
a row in every fleet command's output.

```bash
docker exec hrm_web php artisan tinker --execute \
  "foreach (App\Models\Central\Tenant::all() as \$t) { echo \$t->id.' '.\$t->status.PHP_EOL; }"
```

Archive via the operator panel (`/admin/ui/tenants/{id}/archive`) — which keeps
every byte of data — not by dropping databases.

---

## Logs

```bash
docker logs hrm_web       --tail 200     # app + nginx
docker logs hrm_scheduler --tail 200     # scheduled task output
docker logs hrm_queue     --tail 200     # job failures
docker logs $(docker ps --filter name=traefik -q) --tail 200 | grep -i acme
```

`LOG_CHANNEL=stderr`, so application logs go to the container log, not to
`storage/logs/`. Failed jobs are also browsable in the operator panel at
`/admin/ui/failed-jobs`.
