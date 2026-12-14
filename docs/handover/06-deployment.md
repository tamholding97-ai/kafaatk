# 06 — Deployment

> **Supersedes `Web/source_code/DEPLOYMENT.md`**, whose billing and TLS sections
> are both wrong. See [09](09-known-issues-and-traps.md#documentation-that-was-wrong).

## The compose files — read this first

There are **three** `docker-compose.yml` files in this repository and they are
not interchangeable. Getting this wrong is the fastest way to take the platform
down.

| File | Status |
| --- | --- |
| `deploy/hrm-prod/docker-compose.yml` | ✅ **The deployed stack.** A faithful copy of `/srv/hrm-prod/docker-compose.yml`, verified 2026-10-08. |
| `deploy/hrm-prod/docker-compose.proposed.yml` | ⛔ A 2026-09-02 redesign, **never applied**, with four documented blockers. Parts are worth landing; read its header. |
| `Web/source_code/docker-compose.yml` | ⚠️ Generic reference. Not deployable here. |

**The live file lives on the server and is not generated from this repo.**
The deploy rsyncs application source into `/srv/hrm-prod/src/`, while compose
runs from `/srv/hrm-prod/` one level up. That separation is the only reason the
other two files have never caused an outage — `Web/source_code/docker-compose.yml`
physically lands on the production host on every deploy.

If you change the production stack, change it on the server **and** mirror it
into `deploy/hrm-prod/docker-compose.yml` in the same change.

## The deploy

`.github/workflows/deploy.yml`, **manual trigger only** (`workflow_dispatch`).
This is a live HRM system for real companies, not a preview environment.

Inputs: `target` (`both` | `backend` | `spa`), `skip_tests` (emergencies only).
`concurrency: deploy-production` prevents two deploys racing into the same tree.

Steps:

1. **Test gate** — reuses `ci.yml`. A *failed* gate blocks; a *skipped* one does not.
2. **Record `DEPLOYED_SHA`** — what is currently live.
3. **Snapshot for rollback** — hard-links `src` to `src.rollback`.
4. **Rsync** `Web/source_code/` → `/srv/hrm-prod/src/`.
   `--exclude='.env'` is **not optional**: the box holds the only copy of the
   real secrets. `--delete` is safe for everything else.
5. **Build and restart** — `docker compose build && docker compose up -d`.
6. **Clear caches** — `config:clear`, `cache:clear`.
7. **Smoke test** — apex must return 200, and `/central-health` must report
   `"status":"ok"`, with retries.

Required repo secrets: `DEPLOY_SSH_KEY`, `DEPLOY_HOST`, `DEPLOY_USER`.

**Nothing in CI touches the database, the tenancy schema, or Traefik's static
config.** Those stay manual, by design — see `deploy/hrm-prod/RUNBOOK.md`.

### Manual deploy

```bash
rsync -az --delete --exclude='.git' --exclude='.env' --exclude='storage/logs/*' \
  Web/source_code/ deploy@147.93.56.103:/srv/hrm-prod/src/
ssh deploy@147.93.56.103 'cd /srv/hrm-prod && docker compose build && docker compose up -d'
```

### Rollback

```bash
ssh deploy@147.93.56.103 '
  cd /srv/hrm-prod
  rm -rf src && mv src.rollback src
  docker compose build && docker compose up -d
'
```
Only one snapshot is kept, so roll back before deploying again.

## CI

`.github/workflows/ci.yml`, on push to `main`:

- **Laravel (PHP 8.3)** — asserts `vendor/` is present and composer is not
  needed, lints changed PHP files, Pint dry-run, Pest suite
- **Flutter 3.44.5** — `pub get`, `analyze`, VM tests, headless Chrome tests,
  `build web`

## The hard constraints

These are not style preferences. Each one has already caused an outage or
would.

### `composer install` / `composer update` are blocked

`pre-install-cmd` / `pre-update-cmd` in `composer.json` refuse to run. This is a
licensed product shipped with a committed `vendor/`. Do not work around it, and
do not run the `composer setup` script (it calls `composer install`).
Dependency changes happen out of band.

### `php artisan optimize` can never succeed

`route:cache` tries to serialise the Closure routes in `routes/web.php:29` and
`routes/api.php:6` and exhausts memory. `AppServiceProvider` auto-queues an
`optimize` job on every boot; in production that job is parked on the
**unworked** queue `deferred-optimize` so the worker does not OOM-loop.
**If you ever drain that queue, the worker will start OOM-looping.**

Leaving config uncached is also what keeps the DB-driven mail / storage /
Pusher settings applying — see the `configurationIsCached()` branch in
`AppServiceProvider`.

### PHP must be ≥ 8.3

`vendor/composer/platform_check.php` hard-fails below it, despite
`composer.json` claiming `^8.2`. The image pins `serversideup/php:8.4-fpm-nginx`
and installs `gd bcmath exif intl`, which that base omits.

### The vendor `/install` wizard must never run

Disabled via `symfony/handler` in `extra.laravel.dont-discover`.
`HandlerRepository::handlerFinished()` **drops every table** and re-imports
`database/sql/hrm_regular.sql`. Its only other effects are already true of the
shipped tree.

### `SESSION_DOMAIN` must stay empty

A leading-dot domain makes one session valid on every tenant subdomain. This is
the entire tenant session boundary. See [01](01-tenancy-architecture.md#session-isolation).

### `trustProxies` is scoped

`bootstrap/app.php` trusts `172.16.0.0/12` (the Docker range). Without it
`redirect()->back()` emits `http://` URLs behind Traefik and the session cookie
crosses a plaintext hop. Do not widen it to `*`.

## The box

| | |
| --- | --- |
| Host | `147.93.56.103` (Hostinger VPS), shared with the unrelated Tawseel project |
| Access | `ssh -i ~/.ssh/tawseel/deploy_ed25519 deploy@147.93.56.103` |
| Stack | `/srv/hrm-prod/` — `hrm_web` (:8080), `hrm_scheduler`, `hrm_queue` |
| Proxy | `/srv/tawseel-shared/` — Traefik v3, shared with Tawseel |
| MySQL | `tawseel_mysql` container, MySQL 8.4, shared |
| Databases | `kafaat_central` + one `tenant_<id>` per customer |
| SPA | `deploy/kafaat-spa/` — nginx container at `app.kafaatk.com` |

The `kafaat` MySQL user is granted `kafaat_central.*` and `` `tenant\_%`.* ``
only. It cannot reach `hrm_prod` (the pre-SaaS single-tenant database, still
present) or any `tawseel_*` database. `deploy/hrm-prod/grants.sql` holds the
grants.

Because Traefik and MySQL are **shared with another product**, a careless
restart or a static-config edit affects that product too. Treat
`/srv/tawseel-shared/` as someone else's house.

## Health endpoints

```bash
curl -sf https://kafaatk.com/central-health        # used by the deploy smoke test
docker exec hrm_web php artisan platform:health    # fuller check, non-zero on failure
```
