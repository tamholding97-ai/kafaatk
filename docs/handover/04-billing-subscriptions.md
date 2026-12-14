# 04 — Billing and subscriptions

All billing lives in the **central** database. No tenant database contains a
price, an invoice or a card. Tables: `plans`, `subscriptions`, `invoices`,
`payments`, `webhook_events`.

Config: [config/billing.php](../../Web/source_code/config/billing.php) — three
keys and exactly one gateway.

```php
'gateway'  => env('BILLING_GATEWAY', 'stripe'),
'gateways' => ['stripe' => StripeGateway::class],
```

> ⚠️ **`BILLING_GATEWAY=manual` does not exist.** A manual/simulated gateway
> was built (`56bb842`) and removed (`685032c`). Setting it throws
> `RuntimeException: Unknown billing gateway [manual]` on every checkout and
> every webhook. `DEPLOYMENT.md` documented three `BILLING_*` env vars that
> are not real; see [09](09-known-issues-and-traps.md#documentation-that-was-wrong).

## ⚠️ Billing is not live yet

**VERIFIED 2026-10-08 against production.**

| | |
| --- | --- |
| Stripe mode | **`test`** (`payment_gateway_settings.mode`), gateway enabled |
| Platform mail | **not configured** — `mailer` is empty |

Two consequences the new team must not discover the hard way:

1. **No real money has ever been taken.** The central database holds 14 paid
   invoices, 25 payment rows and a 57,389 total — all of it **test-mode**.
   Treat every figure in the billing tables as test data until the first live
   charge settles.
2. **Every billing email is discarded.** `platform:health` reports
   *"not configured — signup, invoice and dunning mail is discarded"*. Customers
   receive no signup confirmation, no invoice and no dunning notice. The
   dunning cycle in this document runs and changes state correctly; the
   customer is simply never told. Suspending a workspace after 14 silent days
   is not a defensible customer experience.

### Go-live checklist

- [ ] Configure platform mail (operator panel → Mail settings) and send a test
- [ ] Verify a customer actually receives invoice and dunning mail
- [ ] Switch Stripe to live mode and enter live API keys
- [ ] Register the live webhook endpoint and confirm signature verification
- [ ] Reconcile or clear the test-mode invoices, payments and subscriptions
- [ ] Re-check `platform:health` shows `Payments: live mode` and `Mail: ok`
- [ ] Only then treat `active` subscriptions as revenue

## Subscription states

Constants on [`App\Models\Central\Subscription`](../../Web/source_code/app/Models/Central/Subscription.php):

| State | Meaning | Workspace usable? |
| --- | --- | --- |
| `trialing` | On trial, no payment taken yet | yes |
| `active` | Paid and current | yes |
| `past_due` | A payment failed; grace period running | yes |
| `suspended` | Grace and retries exhausted | **no** — 402 |
| `cancelled` | Customer cancelled | until period end |
| `expired` | Period ended with no renewal | **no** |

Two constants govern the dunning window, both in
[`SubscriptionManager`](../../Web/source_code/app/Services/Billing/SubscriptionManager.php):

```php
public const GRACE_DAYS = 14;
public const MAX_DUNNING_ATTEMPTS = 4;
```

A subscription is suspended only when **both** are exhausted — 14 days have
passed *and* four charge attempts have failed. That is deliberately generous;
withdrawing access from a company's whole HR system over a card that expired is
a serious act.

## The money loop

```
signup --> startTrial()
              |
              v
        [trialing] --(period ends)--> billing:charge-due (02:00 daily)
                                            |
                        Stripe charges the saved card
                                            |
                          webhook ----------+----------
                          |                            |
                recordPaymentSucceeded()      recordPaymentFailed()
                          |                            |
                      [active]                    [past_due]
                                                       |
                                       billing:sweep (03:00 daily)
                                       grace spent AND retries spent
                                                       |
                                                  [suspended]
                                                       |
                                          EnsureTenantIsActive -> 402
```

**Order matters and is intentional.** `tenants:backup` 01:00 → `billing:charge-due`
02:00 → `billing:sweep` 03:00. Charging runs before sweeping so a card that
succeeds today is never swept an hour later by a grace period that had already
lapsed, and the night's backup predates any money movement.

### `sweepExpired()` was missing in production

Worth knowing as a cautionary tale: `sweepExpired()` existed and was covered by
the verification suite, but **nothing ever called it**. A failed payment opened
a grace period that never resolved, so a workspace could use the product
indefinitely without paying. The scheduler entry in
[routes/console.php](../../Web/source_code/routes/console.php) is what closed
that. A tested function that is never scheduled is worse than an untested one,
because it stops anyone worrying about it.

## Stripe

- Checkout-session mode. The customer never hands a card to this application.
- **Credentials are read from the central database, not from `.env`.**
  Operator panel → Billing → Payment settings. `StripeGateway::isConfigured()`
  gates checkout on them.
- `customer_creation => 'always'`, so a card is saved and renewals can be
  charged without the customer returning.
- **Recurrence is owned by this application, not by Stripe.** We do not use
  Stripe subscriptions; `billing:charge-due` decides when to charge. If you
  ever move to Stripe-side recurrence, the sweep and the charge command both
  become wrong at once.
- Webhook signature verification uses the **raw request body**. Any middleware
  that re-encodes JSON breaks it.
- Webhook handling order is **verify → claim → apply**, with the claim written
  to `webhook_events` so a redelivery is idempotent. Three layers of
  idempotency protect against double-charging.
- Failed or unprocessed webhooks are visible in the panel at
  `/admin/ui/webhooks`, and can be **replayed**.

## Enforcement — what a lapsed subscription actually does

[`EnsureTenantIsActive`](../../Web/source_code/app/Http/Middleware/EnsureTenantIsActive.php)
runs inside the `tenant` middleware group, after tenancy is initialised.

How hard it enforces is an **operator setting**, not a constant —
`PlatformSetting::enforcement()`, set at
Billing → Payment settings → Enforcement:

| Mode | Effect |
| --- | --- |
| `full` | Whole workspace returns 402 |
| `writes` | Reads work; `POST`/`PUT`/`PATCH`/`DELETE` return 402 |
| `off` | No enforcement. Short-circuits before the status lookup, so it also removes the per-request central query |

**It never destroys data in any mode.** A suspended tenant keeps its database,
its Traefik router and its certificate; only access is withdrawn. Paying
reinstates it immediately.

The 402 is rendered as a branded `errors.workspace-suspended` page for browsers
and a JSON envelope for API clients — a raw 402 is useless to the person
holding the phone.

> The enforcement setting is read from *inside* tenant context. An earlier
> version wrote it where nobody read it, so turning enforcement off had no
> effect at all. The model's comments document this; do not move the read.

## Plan limits

Enforced by an **observer**, not a FormRequest, because there are three paths
that create a user (web, API, import) and a FormRequest only covers one.

## What an operator can do

Panel routes in [routes/central.php](../../Web/source_code/routes/central.php):

| Action | Route | Note |
| --- | --- | --- |
| Change plan | `POST /admin/ui/subscriptions/{id}/plan` | **No proration.** |
| Extend period | `.../extend` | The goodwill lever |
| Suspend | `.../suspend` | Immediate |
| Reactivate | `.../reactivate` | Immediate |
| Issue invoice | `.../invoice` | |
| Void invoice | `POST /admin/ui/invoices/{id}/void` | |
| Mark invoice paid | `.../mark-paid` | ⚠️ **Does not reactivate a suspended workspace.** Mark paid *and* reactivate. |
| Replay webhook | `POST /admin/ui/webhooks/{id}/replay` | |
| Edit plans | `/admin/ui/plans` | |
| Archive / restore tenant | `/admin/ui/tenants/{id}/archive` | Archive keeps all data |
| Impersonate | `POST /admin/tenants/{id}/impersonate` | See below |

### Impersonation

Issues a short-lived stancl impersonation token and drops the operator into the
tenant as one of its users. It is audited.

Two things to know:

- `TenantImpersonator::TOKEN_TTL_SECONDS` is used **only in the audit record**.
  The real lifetime is stancl's `UserImpersonation::$ttl`. Changing the
  constant changes the log and nothing else.
- `TenantImpersonator::end()` exists but **nothing calls it** — there is no
  "end impersonation" route. The audit trail therefore records starts without
  durations, and the session ends when the token expires or the operator logs
  out. Wiring an explicit end is a small, worthwhile task.

> Operator **roles are not enforced at the route layer.** Any authenticated,
> active operator can reach every panel action except the few with their own
> checks. If you add staff who should not be able to suspend customers or
> impersonate, add the authorisation first. See [09](09-known-issues-and-traps.md).

## Seeding the plan catalogue

```bash
docker exec hrm_web php artisan central:seed-plans
```

Creates or updates the plans. Idempotent. `config('billing.default_plan')`
(currency default `SAR`) decides what a self-service signup lands on; if that
slug does not exist the tenant is still created with no subscription, and the
log records it.
