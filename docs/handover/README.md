# Kafaat platform — engineering handover

Written for engineers who know Laravel and have never seen this codebase.

Kafaat is a multi-tenant HRM/attendance SaaS. It began as a single-company
CodeCanyon product (TrustedHRM) and was converted to database-per-tenant
multi-tenancy in Aug 2026. It is live, it has paying customers, and the
conversion layer is hand-written — so most of what will surprise you is in the
seams between the vendor's code and ours.

**Read `09-known-issues-and-traps.md` before you touch production.** It is not
an appendix. Several things in this platform fail in ways that look like a
different problem than they are, and two of them can take every customer
offline at once.

## Reading order

| | | |
| --- | --- | --- |
| 1 | [00-overview.md](00-overview.md) | What the system is and how the pieces fit |
| 2 | [01-tenancy-architecture.md](01-tenancy-architecture.md) | How one codebase serves many isolated customers |
| 3 | [02-creating-a-tenant.md](02-creating-a-tenant.md) | Signup, provisioning, and what a tenant needs to actually work |
| 4 | [03-subdomains-routing-tls.md](03-subdomains-routing-tls.md) | DNS → Traefik → middleware, and how certificates are issued |
| 5 | [04-billing-subscriptions.md](04-billing-subscriptions.md) | Plans, states, Stripe, suspension |
| 6 | [05-operations-runbook.md](05-operations-runbook.md) | Day-to-day: commands, schedule, backups, triage |
| 7 | [06-deployment.md](06-deployment.md) | How code reaches production, and the constraints on it |
| 8 | [07-mobile-and-web-apps.md](07-mobile-and-web-apps.md) | The Flutter mobile app and the web SPA |
| 9 | [08-access-and-credentials.md](08-access-and-credentials.md) | What to get transferred, what to rotate |
| 10 | [09-known-issues-and-traps.md](09-known-issues-and-traps.md) | **The expensive lessons** |

## "I need to…"

| Task | Go to |
| --- | --- |
| Add a new customer | [02](02-creating-a-tenant.md) — use signup, not the CLI |
| Work out why a subdomain shows 404 | [03](03-subdomains-routing-tls.md#when-a-subdomain-does-not-work) |
| Work out why a customer's admin cannot log in | [02](02-creating-a-tenant.md#the-admin-usability-trap) |
| Deploy a change | [06](06-deployment.md#the-deploy) |
| Understand a failed payment | [04](04-billing-subscriptions.md) |
| Restore a tenant's data | [05](05-operations-runbook.md#backup-and-restore) |
| Run a migration against every tenant | [05](05-operations-runbook.md#command-reference) — `tenants:migrate-all` |
| Build and ship the mobile app | [07](07-mobile-and-web-apps.md) |
| Take over the accounts | [08](08-access-and-credentials.md) |

## Conventions in these docs

- Paths are relative to the repository root unless they start with `/srv`,
  which means the production host.
- "Central" means the `kafaat_central` database and the apex domain.
  "Tenant" means one customer, their subdomain and their `tenant_<id>` database.
- Anything marked **VERIFIED 2026-10-08** was read off the live server on that
  date rather than inferred from the code.
- No passwords, keys or tokens appear in this repository. [08](08-access-and-credentials.md)
  says what exists and where, not what it is.
