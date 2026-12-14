# 03 — Subdomains, routing and TLS

**Read this before changing anything about Traefik, DNS or the compose labels.**
This is where the platform fails hardest and least obviously: a mistake here
does not throw an error in the app, it fails the TLS handshake before any HTTP
is exchanged, so the application logs are empty and everything looks fine from
the inside.

## The whole path

```
*.kafaatk.com  A  147.93.56.103          (wildcard DNS, Hostinger)
      |
      v
Traefik v3  (shared, /srv/tawseel-shared/)
      |
      +-- router "kafaat-spa"   prio 3000   Host(app.kafaatk.com)   -> SPA container
      +-- router "hrm"          prio 1000   Host(kafaatk.com) || Host(www...)  -> hrm_web
      +-- router "hrm-tenants"  prio  500   Host(a...) || Host(b...) || ...    -> hrm_web
                                            ^ generated file, one Host() per tenant
      |
      v
hrm_web :8080
      |
      +-- central host -> routes/central.php      (middleware: web, central)
      +-- anything else -> tenant route files      (middleware: web, tenant)
```

Routers are matched by **priority**, highest first. The ladder exists because
Traefik v3 otherwise orders routers by *rule length*, and the tenant rule — a
long `||` chain — would outrank and swallow `app.kafaatk.com`.

## DNS

A wildcard `*.kafaatk.com` A-record plus apex and `www`, all pointing at
`147.93.56.103`, on Hostinger DNS. A new tenant needs **no DNS change**; the
wildcard already covers it. What a new tenant does need is a Traefik router —
which is the part that is easy to forget.

## TLS — one mechanism, always live

**VERIFIED 2026-10-08.**

Certificates are issued **per hostname over HTTP-01** by the shared
`letsencrypt` resolver. The Traefik static config defines exactly two
resolvers, `staging` and `letsencrypt`, both HTTP-01.

> **There is no wildcard certificate and no DNS-01 resolver on this box.**
> Several documents in this repository used to imply otherwise. If you read
> anything referring to `letsencrypt-dns` or `*.kafaatk.com` SANs, it is
> describing a design that was planned and never deployed. See
> [09](09-known-issues-and-traps.md#documentation-that-was-wrong).

Because HTTP-01 cannot issue a wildcard, **every tenant hostname must be named
explicitly** in a router for Traefik to request a certificate for it. That is
what `tenants:sync-routes` is for, and why it is load-bearing rather than a
convenience.

### `tenants:sync-routes`

[app/Console/Commands/TenantsSyncRoutes.php](../../Web/source_code/app/Console/Commands/TenantsSyncRoutes.php)

Writes `hrm-tenants.yml` into `/traefik-dynamic` (default; `TRAEFIK_DYNAMIC_PATH`
is unset in production). In `hrm_web` that is a **read-write bind of
`/srv/tawseel-shared/traefik/dynamic`** — the same host directory the Traefik
container mounts at `/etc/traefik/dynamic`, with `providers.file.watch: true`.
Writes are hot-loaded in seconds.

Output shape:

```yaml
http:
  routers:
    hrm-tenants:
      rule: "Host(`a.kafaatk.com`) || Host(`b.kafaatk.com`) || ..."
      entryPoints: [websecure]
      service: hrm-tenants
      tls:
        certResolver: letsencrypt
  services:
    hrm-tenants:
      loadBalancer:
        servers:
          - url: "http://hrm_web:8080"
```

It runs in three places:

- inline on signup (`TenantSignupController::publishRoutes()`)
- hourly from the scheduler, as a reconciler
- by hand, whenever you need it: `docker exec hrm_web php artisan tenants:sync-routes`

`--dry-run` prints what it would write.

**Suspended tenants keep their router.** Access is withdrawn in the
application (a 402), not at the proxy — so a customer who pays their invoice is
usable again immediately, with no certificate churn.

### Things that will bite you

- **`http://hrm_web:8080` is hardcoded** (`TenantsSyncRoutes.php:148`).
  Renaming the web container breaks **every tenant** while the apex keeps
  working off its Docker labels. A partial outage that looks like a tenancy bug.
- **Let's Encrypt allows 50 certificates per registered domain per week.** At
  11 hosts that is comfortable. Onboarding more than ~50 tenants in one week
  hits the ceiling, and that is the only real argument for revisiting a
  wildcard. Plan a bulk migration around it.
- The command reads its path with `env()` rather than `config()`. Safe only
  because config caching can never succeed on this product (see
  [06](06-deployment.md)). If that ever changes, it silently uses the default.
- The dynamic directory must stay writable by the container user (`www-data`,
  uid 33). The file on disk is owned `www-data:www-data`.

## The app side

[bootstrap/app.php](../../Web/source_code/bootstrap/app.php) registers central
routes with an explicit `->domain()` per central host, and tenant route files
with **no** domain constraint — so any host that is not central falls through
to the tenant stack and must resolve to a tenant or be rejected.

The `tenant` middleware group, in order:
`InitializeTenancyByDomain` → `PreventAccessFromCentralDomains` →
`EnsureTenantContext` → `EnsureTenantIsActive` → `Localization`.

Ordering is enforced by `makeTenancyMiddlewareHighestPriority()`. Tenancy must
initialise before anything that touches the database.

### Reserved subdomains

115 exact labels plus 3 patterns, in
[config/tenancy_domains.php](../../Web/source_code/config/tenancy_domains.php).
Three reasons a label is on that list:

- **infrastructure** — taking `mail` or `ns1` would break real services
- **impersonation** — a tenant on `admin`, `billing` or `support` could phish
  other customers from a legitimate-looking address on our own domain
- **future use** — reserving is free; reclaiming a live tenant's subdomain
  later means a migration and an awkward customer conversation

`app` is reserved because it is the SPA.

### Unknown subdomain → branded 404

Fails closed. Nothing is resolved and nothing is served from another workspace.
The visitor gets `errors.workspace-not-found` rather than stancl's default 500,
which would leak that this is a multi-tenant platform.

## When a subdomain does not work

Work down this list; it is ordered by how often each is the answer.

```bash
# 1. Is the tenant actually in the generated router file?
grep '<label>' /srv/tawseel-shared/traefik/dynamic/hrm-tenants.yml
#    Missing -> the sync never ran or failed:
docker exec hrm_web php artisan tenants:sync-routes

# 2. Does a central domains row exist?
docker exec hrm_web php artisan tinker --execute \
  "var_dump(App\Models\Central\Tenant::find('<label>')?->domains->pluck('domain'));"
#    Missing -> created by tenant:provision instead of signup (see 02)

# 3. TLS handshake, as distinct from an HTTP error
curl -vI https://<label>.kafaatk.com 2>&1 | grep -i 'SSL\|certificate\|HTTP/'
#    Handshake failure  -> routing/cert problem, keep reading
#    HTTP 4xx/5xx       -> routing is FINE, it is an app problem

# 4. What Traefik thinks it has
docker logs $(docker ps --filter name=traefik -q) --tail 100 | grep -i 'acme\|certificate\|error'

# 5. Rate limit?
#    "too many certificates already issued" in the Traefik log means the
#    50/week ceiling. Nothing to do but wait; do not loop retries.
```

A branded 404 page means routing and TLS both worked and no tenant exists at
that label. That is a data question, not an infrastructure one.
