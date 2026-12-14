# 00 — Overview

## What the product is

An HRM and attendance system: employees clock in and out (web, mobile, selfie,
GPS-validated), managers approve leave, HR runs payroll, admins configure
shifts and permissions. Each customer company is a **tenant** with its own
subdomain and its own database.

The HRM feature set is a licensed CodeCanyon product (TrustedHRM by OnestTech).
The multi-tenancy, billing, operator panel, deployment and the web SPA are
ours. When something behaves oddly, the first useful question is usually
"is this vendor code or ours?" — see [09](09-known-issues-and-traps.md#telling-vendor-code-from-ours).

## The three front doors

| Host | Serves | Database | Routes |
| --- | --- | --- | --- |
| `kafaatk.com`, `www.kafaatk.com` | Landing, signup, checkout, operator panel | `kafaat_central` | `routes/central.php` |
| `<label>.kafaatk.com` | One customer's HRM workspace | `tenant_<label>` | `web.php`, `user.php`, `report.php`, `settings.php`, `hrm-setup.php`, `payroll.php` |
| `app.kafaatk.com` | Flutter Web SPA (employee self-service) | — (calls the API) | static nginx container |

Mobile apps call `https://<label>.kafaatk.com/api/v1/...`. The SPA at
`app.kafaatk.com` asks the employee for their workspace label first, then does
the same.

`<label>` is simultaneously the tenant's primary key, its subdomain and the
suffix of its database name. `acme` → `acme.kafaatk.com` → `tenant_acme`.
That identity is deliberate and load-bearing; see [01](01-tenancy-architecture.md).

## Repository layout

Three independent trees, one git repo, no shared build.

```
Web/source_code/      Laravel 12 / PHP 8.2+ — admin web app, the REST API,
                      the central app, billing, the operator panel.
                      Ships a committed vendor/; composer install is BLOCKED.
Flutter/source_code/  The employee mobile app (Android/iOS).
web-app/              The Flutter Web SPA served at app.kafaatk.com.
deploy/               Production compose stacks and the cutover runbook.
docs/                 These documents, plus historical audits.
```

## Production at a glance

**VERIFIED 2026-10-08.**

- One Hostinger VPS, `147.93.56.103`, shared with an unrelated project (Tawseel).
- Shared Traefik v3 reverse proxy, shared MySQL 8.4 container (`tawseel_mysql`).
- Kafaat's stack lives at `/srv/hrm-prod/`: containers `hrm_web`,
  `hrm_scheduler`, `hrm_queue`.
- Databases: `kafaat_central` plus one `tenant_<id>` per customer. The `kafaat`
  MySQL user is granted `kafaat_central.*` and `` `tenant\_%`.* `` only, so the
  app can create tenant databases but cannot reach the neighbouring project's.
- 11 tenants exist. Two have active subscriptions, one is past due, eight are
  suspended and most of those are test artifacts from the build. Classifying
  and archiving them is outstanding — see [05](05-operations-runbook.md#tenant-inventory).
- **The platform serves real workspaces but is not commercially live.** Stripe
  is in test mode and platform mail is unconfigured, so no real payment has
  been taken and no billing email reaches a customer. See
  [04](04-billing-subscriptions.md#billing-is-not-live-yet).

## Glossary

| Term | Means |
| --- | --- |
| **Central** | The apex domain and the `kafaat_central` database. Holds tenants, domains, plans, subscriptions, invoices, operators. No employee data, ever. |
| **Tenant** | One customer company. A row in `central.tenants`, a hostname, and a `tenant_<id>` database. |
| **Workspace** | What we call a tenant in customer-facing copy. Same thing. |
| **Operator / super-admin** | Our staff. Lives in `central.super_admins`, logs into the operator panel on the apex. Entirely separate from a tenant's `users` table. |
| **Company / branch** | The *vendor's* internal multi-company layer, still present inside every tenant database. Almost always exactly one company and one branch per tenant. Not the same thing as a tenant — see [01](01-tenancy-architecture.md#two-layers-of-multi-tenancy). |
| **Addon / module** | `Modules/*`, the vendor's plugin system (nwidart). Enabled per deployment, not per tenant. |
| **Baseline** | `database/schema/tenant-baseline.sql`, the generated schema every new tenant database is built from. There are no core migrations. |

## Where to look when something breaks

| Symptom | Most likely cause | Doc |
| --- | --- | --- |
| New subdomain won't load / TLS error | Missing from the generated Traefik router file | [03](03-subdomains-routing-tls.md) |
| Branded "workspace not found" 404 | No tenant with that label — this is the correct fail-closed response | [03](03-subdomains-routing-tls.md) |
| Customer's admin can't log in, looks like a bad password | Missing shift / attendance config / permission rows | [02](02-creating-a-tenant.md#the-admin-usability-trap) |
| Everyone in one workspace gets 402 | Subscription lapsed and the sweep suspended it | [04](04-billing-subscriptions.md) |
| Employee stuck on "break", app shows a locked overlay | Stale attendance row; hourly fail-safe should clear it | [09](09-known-issues-and-traps.md) |
| Scheduled jobs silently not running | `hrm_scheduler` down, or the task threw before logging | [05](05-operations-runbook.md) |
| Images and uploads 404 across the app | `/files/*` auth or CORS | [09](09-known-issues-and-traps.md) |
