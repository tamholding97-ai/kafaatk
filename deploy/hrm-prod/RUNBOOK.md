# Cutover runbook — single-tenant `hrm_prod` → multi-tenant

**Governing rule: `hrm_prod` is never written to, renamed, or dropped at any
point in this procedure.** Every step reads from it. That single property is
what makes the rollback "point the old stack back at it" with no database
restore.

Files here:

| File | What |
| --- | --- |
| `traefik-resolvers.snippet.yml` | append to the shared Traefik static config |
| `docker-compose.yml` | the merged stack — replaces `/srv/hrm-prod/docker-compose.yml` |
| `grants.sql` | central DB + `kafaat` user, pattern-scoped |
| `preflight.sql` | read-only blockers, run days ahead |
| `schema-diff.sh` | live schema vs `tenant-baseline.sql` |
| `verify.sh` | post-cutover checks |

---

## Phase 1 — ahead of the window (each step independently reversible)

**A. Agree the tenant label with the customer.**
It becomes the database name, the subdomain and the primary key, and is
immutable in practice. Must match `/^[a-z][a-z0-9_]{1,39}$/` and must not be in
`config/tenancy_domains.php` `reserved` — note `kafaat`, `kafaatk`, `hrm`,
`trustedhrm`, `onest` are all reserved, as is `app`.
**Their URL changes from `kafaatk.com` to `<label>.kafaatk.com`. Bookmarks and
saved browser passwords will break.** That is a customer conversation, not a
deployment detail.

**B. Pre-flight.** `mysql < preflight.sql` and `./schema-diff.sh`. Read-only.

**C. Fix duplicate/empty `users.email` in `hrm_prod`.**
The baseline adds `users_email_unique`, and that index has no `deleted_at` in
it, so a *soft-deleted* duplicate still violates it. This is the one thing
changed at source before the window, because deciding which of two employees'
accounts survives is a human call.

**D. Rehearse, twice.**
`Web/source_code/scripts/test_tenancy_stack.sh` already builds a throwaway
MySQL and drives the real `Tenant::create()` pipeline. Two changes: retarget
`APP=`, and switch `mysql:8.0` → **`mysql:8.4`** to match production — that is
what exercises `caching_sha2_password`, one of the two live risks.
Rehearse the whole of Phase 2 against a dump of `hrm_prod`. **Twice.** If the
second run needs any improvisation, the runbook is not finished.

**E. Traefik: add the DNS-01 resolvers.** One restart, ~2-5 s of
`ECONNREFUSED` for every site on the box (including Tawseel production).
Details and the zero-downtime alternative are in
`traefik-resolvers.snippet.yml`.

**F. Staging dry run.** Publish a temporary file-provider router using
`staging-dns`, with SAN **`*.kafaatk.com` only** — never `main: kafaatk.com`
plus a wildcard SAN, because that staging certificate would also cover the live
apex. Confirm the issuer says STAGING, confirm the apex is undisturbed, confirm
`dig +short TXT _acme-challenge.kafaatk.com` is empty afterwards, then delete
the file. Abort the whole TLS plan if this fails twice — do not try production.

**G. `grants.sql`,** then prove it:

```bash
docker run --rm --network tawseel_proxy mysql:8.4 \
  mysql -h tawseel_mysql -ukafaat -p"$KAFAAT_DB_PASSWORD" \
  -e "CREATE DATABASE tenant_grantprobe; USE tenant_grantprobe;
      CREATE TABLE t(id INT); DROP DATABASE tenant_grantprobe; SELECT 'ok';"

# and that the app image's mariadb-client can actually authenticate:
docker compose exec -T web mysqldump --host=tawseel_mysql --user=kafaat \
  --single-transaction --routines kafaat_central | head -5
```

Both must succeed. This is the check that catches `caching_sha2_password` and
the `SHOW_ROUTINE` requirement — "backups silently produced nothing" has
precedent on this stack.

**H. Ship the SPA** (`deploy/kafaat-spa/deploy.sh`). Zero downtime:
`app.kafaatk.com` is a 404 today, so there is nothing to break. It gets an
ordinary HTTP-01 certificate and `priority=3000` from day one, so nothing about
it changes when the wildcard router appears in the window.

**I.** `mkdir -p /srv/hrm-prod/traefik-standby && chown 33:33` (the image runs
as `www-data`).

**J.** Snapshot `/srv/hrm-prod/src/` so the rollback rsync has a documented
predecessor.

---

## Phase 2 — the window

Budget **60–90 minutes** with a rehearsed runbook; announce 3 hours.

| # | Action | Verify |
| --- | --- | --- |
| 1 | `artisan down --secret=<random> --render=errors::503` | `/` → 503, `/<secret>` → 302 |
| 2 | `docker compose stop scheduler queue` — nothing writes `hrm_prod` from here | `docker compose ps` |
| 3 | Cold backup: `mysqldump hrm_prod` **and** `docker run --rm -v hrm-prod_hrm_storage:/s -v /srv/backups:/b alpine tar czf /b/storage-precutover.tgz -C /s .` | both non-empty; `tar tzf` lists |
| 4 | `rsync -az --delete <repo>/Web/source_code/ deploy@…:/srv/hrm-prod/src/` — do **not** ship a local `.env` | record `git rev-parse HEAD` |
| 5 | Install this `docker-compose.yml`, update `.env`, create `traefik-standby/` | `docker compose config` parses |
| 6 | `docker compose build && docker compose up -d web` (still in maintenance) | `docker inspect --format '{{.State.Health.Status}}' hrm_web` |
| 7 | `php artisan migrate:central --force` — **never bare `migrate`**: module providers register *tenant* migrations with the default migrator, `performances` FKs a `users` table that does not exist centrally, and you get a half-built central schema | `/<secret>/central-health` → `{"status":"ok","tenants":0}` |
| 8 | `php artisan super-admin:create you@kafaatk.com --role=owner` | record the one-time password |
| 9 | `php artisan central:seed-plans` (idempotent; will not overwrite prices without `--force`) | plan named by `BILLING_DEFAULT_PLAN` exists |
| 10 | Create the tenant through `Tenant::create()` + `->domains()->create()` — the same path signup uses, so `TenantCreated → CreateDatabase → BuildTenantDatabase` runs synchronously and its outcome is known immediately. **Not** `tenant:provision`, which does not create the central `tenants`/`domains` rows | `provisioning_status = completed`; `central-health` → `"tenants":1` |
| 11 | Empty the new schema, then import the reconciled data-only dump — see below | row-count parity + orphan sweep + spot checks |
| 12 | Move uploads **inside** the retained volume — see below | a path from `users.image` resolves on disk |
| 13 | `php artisan tenants:repair-admins <id> --dry-run`, then for real, then dry-run again | third run reports nothing |
| 14 | Soft-delete the throwaway admin created in step 10, re-run `--dry-run` | clean |
| 15 | `php artisan tenants:migrate-all --dry-run` | 0 pending, or 2 `Schema::hasTable`-guarded no-ops |
| 16 | `php artisan tenants:sync-routes` → writes to the **standby** dir | file names `<id>.kafaatk.com` |
| 17 | `docker compose up -d` then `php artisan up` | `./verify.sh <id>` |
| 18 | `tenants:backup --tenant=<id>` then `tenants:restore-drill <id>` | drill passes |
| 19 | Customer smoke test: their real admin signs in at `https://<id>.kafaatk.com/`, sees their employees, opens a payslip | operator-witnessed |

### Step 11 in detail

```bash
# (a) empty the freshly provisioned schema, keeping its structure.
#     DELETE not TRUNCATE: TRUNCATE is refused on an FK-referenced table even
#     with checks off, and DELETE leaves the AUTO_INCREMENT counters, which the
#     explicit ids in the dump then overwrite anyway.
mysql -N -B -e "SELECT CONCAT('DELETE FROM \`',table_name,'\`;')
  FROM information_schema.tables
  WHERE table_schema='tenant_<id>' AND table_type='BASE TABLE';" \
  | { echo 'SET FOREIGN_KEY_CHECKS=0;'; cat; echo 'SET FOREIGN_KEY_CHECKS=1;'; } \
  > /tmp/empty.sql

# (b) data-only dump of everything EXCEPT companies.
#   --no-create-info  : the schema is already correct; live DDL would re-add
#                       the dropped SaaS columns and drop users_email_unique
#   --complete-insert : column-qualified INSERTs, so a column-order difference
#                       can never silently shift data one column left
#   --hex-blob        : JSON/binary survives intact
mysqldump --no-create-info --complete-insert --single-transaction --quick \
  --hex-blob --no-tablespaces --set-gtid-purged=OFF \
  hrm_prod $TABLES_EXCEPT_COMPANIES > /tmp/data.sql

# (c) companies, projected onto the baseline's column set - it LOSES
#     company_uid, subdomain and is_subscription. Lift those values up:
#     subdomain -> the tenant id / domains.domain
#     is_subscription -> the central subscriptions row
#     company_uid -> tenants.data, if it means anything to you

# (d) import. The baseline SEED loads with FK checks on because it is emitted
#     in dependency order; a mysqldump of live data is alphabetical, so it is
#     not.
{ echo 'SET FOREIGN_KEY_CHECKS=0; SET UNIQUE_CHECKS=0; SET AUTOCOMMIT=0;'
  cat /tmp/empty.sql /tmp/companies.sql /tmp/data.sql
  echo 'COMMIT; SET UNIQUE_CHECKS=1; SET FOREIGN_KEY_CHECKS=1;'
} | mysql --max-allowed-packet=512M tenant_<id>
```

Carry the live `migrations` rows across — the baseline seed inserts none, so
without them `tenants:migrate-all` re-runs the module migrations.

### Step 12 in detail

Because this compose keeps the **same** `hrm_storage` volume, the uploads
migration is a move *within* one volume — no volume-to-volume copy, and no
window in which the data exists in only one place.

```bash
docker compose exec -u 0 web sh -c '
  set -e
  cd /var/www/html/storage
  mkdir -p tenant<id>/app/public tenant<id>/framework/{cache/data,sessions,views} tenant<id>/logs
  for d in app/public/*; do
    [ -e "$d" ] || continue
    case "$d" in */seeder) continue;; esac    # shipped demo tree stays central
    mv "$d" tenant<id>/app/public/
  done
  chown -R 33:33 tenant<id>
  find tenant<id> -type d -exec chmod 775 {} +
  find tenant<id> -type f -exec chmod 664 {} +
'
```

`storage/app/backups/tenants/` stays **central**: `TenantsBackup::backupRoot()`
resolves against the central root because the command runs outside
`$tenant->run()`. And `public/storage` is a relative symlink to
`../storage/app/public` (central) — it deliberately does not follow into
`tenant<id>/`, which is what `verify_storage.php` asserts.

Stored paths are relative (`uploads/Y/m/d/...`), so a whole-tree move preserves
them. Spot-check:
`SELECT JSON_EXTRACT(image,'$.file') FROM tenant_<id>.users WHERE image IS NOT NULL LIMIT 5;`

### Why step 13 decides whether anyone can log in

`LoginController` rejects any user with no `user_duty_schedules` row, or whose
`attendance_configurations` row has no weekends or timezone — and
`hasPermission()` reads `user_wise_permissions`, **not the role**. The error
reads like a wrong password.

The admin created in step 10 got all of that from
`TenantProvisioner::makeAdminUsable()`. **The imported users did not go through
that code path.** `tenants:repair-admins` is idempotent and additive-only
(every write behind an existence check, no deletes, no password resets), so it
is safe against real customer data. It also tops up
`billing_read`/`billing_manage` on the lowest surviving `users.id` — after the
import that is the customer's own first user, which is the correct outcome.

---

## Rollback

Abort any time up to step 17:

```bash
cd /srv/hrm-prod
git checkout docker-compose.yml .env          # or restore the .bak copies
rsync -az --delete <previous-src-snapshot>/ /srv/hrm-prod/src/
docker compose down && docker compose build && docker compose up -d
docker compose exec -T web php artisan up
```

Then `curl -s -o /dev/null -w '%{http_code}' https://kafaatk.com/` → 200 and a
real login.

This works because of four properties designed in deliberately:

1. **`hrm_prod` was never written to** — no database restore is needed.
2. **The `hrm_storage` volume is the same volume.** Step 12 is the only
   mutation and is exactly reversible
   (`mv storage/tenant<id>/app/public/* storage/app/public/`), with step 3's
   tarball as belt-and-braces.
3. **The Traefik change is additive and idempotent.** No restart is in the
   rollback path; an unused resolver is inert. Reverting the compose file
   restores `Host(kafaatk.com) || Host(www.kafaatk.com)` with
   `certresolver=letsencrypt`, whose certificate is still in
   `/acme/letsencrypt.json`.
4. **`kafaat_central` and `tenant_<id>` are new databases.** Leave them after a
   rollback — they cost disk and are the evidence for the next attempt.

### Abort criteria — stop and roll back, do not improvise

- Any row-count mismatch in `users`, `attendances`, `pay_slips`,
  `leave_requests`, `salary_generates`, `user_documents`.
- `SET FOREIGN_KEY_CHECKS=1` fails, or any orphan check returns non-zero.
- `users_email_unique` cannot be satisfied without deleting a live user row.
- `tenants:repair-admins --dry-run` still reports broken users after a repair.
- The customer's own admin cannot sign in.
- `tenants:restore-drill` fails.
- Elapsed time exceeds 60% of the announced window with step 11 unverified.

---

## TLS — how it actually works  (corrected 2026-10-08)

> **This section previously described a two-mechanism design with a DNS-01
> wildcard and an inert standby directory. That design was never deployed.**
> Phase 1 step E ("Traefik: add the DNS-01 resolvers") was never carried out.
> What follows is the live configuration, read off the server on 2026-10-08.
> The superseded text is preserved at the bottom of this section so the
> original intent is not lost.

There is **one** mechanism and it is always live.

`tenants:sync-routes` writes `hrm-tenants.yml` into `/traefik-dynamic`
(the default; `TRAEFIK_DYNAMIC_PATH` is unset on the server). In `hrm_web`
that path is a read-write bind of `/srv/tawseel-shared/traefik/dynamic`, which
is **exactly the directory Traefik watches** — the Traefik container mounts the
same host path at `/etc/traefik/dynamic`, and `providers.file.watch` is `true`.
So every write is hot-loaded within seconds. There is no standby copy, and
`/srv/hrm-prod/traefik-standby/` does not exist.

Certificates are issued **per host over HTTP-01**, by the shared `letsencrypt`
resolver. The static config at `/srv/tawseel-shared/traefik/traefik.yml`
defines only two resolvers, `staging` and `letsencrypt`, both HTTP-01.
**There is no `letsencrypt-dns` resolver and no wildcard certificate.**
The generated file says so itself:

```yaml
# One router naming every tenant host explicitly, because the shared
# resolver uses an HTTP-01 challenge and cannot issue a wildcard.
```

### What this means operationally

- **`tenants:sync-routes` is load-bearing.** It is the only thing that puts a
  new tenant's hostname in front of Traefik. Do not disable it, do not remove
  the `publishRoutes()` call in `TenantSignupController`, and do not drop the
  bind mount. A new tenant whose host is missing from `hrm-tenants.yml` fails
  the TLS handshake outright.
- **Let's Encrypt allows 50 certificates per registered domain per week.** At
  11 hosts that is comfortable, but a bulk onboarding above ~50 tenants in one
  week will hit it. That is the ceiling to watch, and the only reason a
  wildcard would ever be worth revisiting.
- The service URL `http://hrm_web:8080` is **hardcoded** in
  `TenantsSyncRoutes.php:148`. Renaming the web container breaks every tenant
  while the apex keeps working off its Docker labels — a partial failure that
  reads like a tenancy bug but is not one.
- `TenantsSyncRoutes` reads its path with `env()` rather than `config()`. That
  is only safe because config caching can never succeed on this product
  (`artisan optimize` OOMs on the Closure routes). If that ever changes, this
  silently falls back to the default.

### Superseded design (not deployed — kept for intent only)

The original plan was a DNS-01 wildcard (`*.kafaatk.com`) via a
`letsencrypt-dns` resolver, with the per-host file as an inert fallback to be
retired after the first unattended renewal. `deploy/hrm-prod/traefik-resolvers.snippet.yml`
holds that resolver definition; it has never been applied. Both
`docker-compose.yml` copies in this repo still carry its fingerprints —
`certresolver=${CERT_RESOLVER:-letsencrypt-dns}` and
`tls.domains[0].sans=*.kafaatk.com` — which is a trap: see
`docs/handover/06-deployment.md`. The deployed compose file sets
`certresolver=letsencrypt` and no `sans`.

One detail from the original text is still true and still worth knowing:
Traefik's certificate store does **not** implement "most specific wins".
`GetBestCertificate` reverse-sorts SAN keys and takes the first match, so an
exact-host certificate would beat `*.kafaatk.com` only because `'a'` > `'*'`
in ASCII. Do not build on that.
