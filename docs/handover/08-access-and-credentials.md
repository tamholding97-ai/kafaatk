# 08 — Access and credentials

**No secret values appear in this document or anywhere else in this
repository's documentation.** This is an inventory: what exists, where it
lives, who holds it, and what to do about it at handover.

Work through the **Act on first** section before anything else.

---

## Act on first

### 1. The Android signing key is in git — decide about this today

`android/keys/kafaatk-upload-key.jks` and `android/key.properties` (which
contains its passwords) are **deliberately committed and pushed to
`origin/main`**, in both Flutter trees. The rationale is recorded in
`web-app/android/.gitignore`, and it states its own expiry condition:

> If the app is ever published and the repo is ever shared more widely, this
> decision should be revisited BEFORE that happens — a published app's signing
> key can never be changed.

**Both conditions are now true.** Release bundles have been built for Play, and
the repository is being handed to a new team.

What this means concretely: **anyone with read access to this repository can
sign an application that Android will accept as an update to this one.** Repo
access *is* release-signing authority. The repository is currently private
(GitHub returns 404 to anonymous callers), which is the only thing containing
this.

Options, in the order they are usually preferred:

1. **Enable Google Play App Signing** if it is not already on. Play then holds
   the app signing key and the committed key becomes an *upload* key only — a
   leaked upload key can be reset by Google. This is the one action that makes
   the problem recoverable.
2. Remove the key and `key.properties` from the working tree and distribute
   them out of band. Note this does **not** remove them from history.
3. Purge them from history (`git filter-repo`) and force-push — disruptive, and
   pointless unless everyone who has cloned is accounted for.

Doing nothing is a defensible choice *if* Play App Signing is on and repo
access stays tightly held. It is not defensible by default.

### 2. Back up the keystore offline, before anything else

If Play App Signing is **not** enabled, losing
`kafaatk-upload-key.jks` permanently ends the ability to ship updates to the
existing app listing. Two offline copies, two locations, verified openable.

### 3. Rotate anything that passed through a chat transcript

During development at least two Sanctum bearer tokens were pasted into a chat
transcript while debugging the attendance API. Treat them as public.

```bash
# revoke all API tokens for a tenant, forcing re-login on mobile
docker exec hrm_web php artisan tenants:run-each \
  "tinker --execute=\"DB::table('personal_access_tokens')->delete();\""
```

### 4. Rotate what is bound to one person

Everything below is currently tied to the outgoing author's personal accounts.
Nothing should stay that way.

---

## Inventory

| System | Where it lives | Currently held by | Action at handover |
| --- | --- | --- | --- |
| **SSH to production** | Private key `~/.ssh/tawseel/deploy_ed25519`; `deploy@147.93.56.103` | Outgoing author | Issue each new engineer their own key, add to `~/.ssh/authorized_keys`, **remove the old one** |
| **Server `sudo`** | `deploy` user on the VPS | Outgoing author | Confirm who should have it |
| **VPS / hosting account** | Hostinger | Outgoing author | Transfer account or add billing+admin contacts |
| **DNS** | Hostinger DNS for `kafaatk.com` | Outgoing author | Transfer. Losing DNS control loses the platform |
| **MySQL `root`** | `tawseel_mysql` container | Outgoing author | Rotate |
| **MySQL `kafaat` user** | `KAFAAT_DB_PASSWORD` in `/srv/hrm-prod/.env` | On the box only | Rotate; grants are in `deploy/hrm-prod/grants.sql` |
| **Laravel `APP_KEY`** | `HRM_APP_KEY` in `/srv/hrm-prod/.env` | On the box only | **Do not rotate casually** — it decrypts stored values; rotating invalidates sessions and any encrypted column |
| **`.env` (production)** | `/srv/hrm-prod/.env` — the only copy, excluded from rsync | On the box only | Back it up somewhere the team controls. **If this file is lost, the stack cannot start.** |
| **Stripe** | API keys stored in the **central database** (operator panel → Billing → Payment settings), not in `.env` | Outgoing author's Stripe account | Transfer the Stripe account, then re-enter keys in the panel |
| **GitHub repo** | `github.com/Ahmed-Habeeb/attendance-system` (private) | Outgoing author | Transfer ownership to an org; audit collaborators |
| **GitHub Actions secrets** | `DEPLOY_SSH_KEY`, `DEPLOY_HOST`, `DEPLOY_USER` | Repo settings | Re-create after rotating the SSH key |
| **Firebase** | Project `kafaat-hrm` | Outgoing author's Google account | Add new owners, then remove the old one |
| **Google Play Console** | App `com.sayndtech.kafaatk` | Outgoing author | Transfer or add admins. Check whether **Play App Signing** is enabled — see "Act on first" |
| **Apple Developer** | iOS distribution | Outgoing author | Transfer if the iOS app ships |
| **Android signing key** | `android/keys/kafaatk-upload-key.jks` + `android/key.properties`, **in git** | Anyone with repo access | See "Act on first" |
| **CodeCanyon licence** | TrustedHRM by OnestTech | Purchasing company | See below |
| **Infra notes** | `~/smart-solutions/tawseel-infra/hrm-prod/` and `~/smart-solutions/credentials.md` §16 | Outgoing author's machine | **Not in this repo.** Must be handed over separately — without it, several of the rows above cannot be located |

> The last row matters more than it looks. Credentials and infrastructure notes
> live on one person's laptop, outside version control. Collect them before
> access ends.

---

## Operator accounts

Platform staff accounts live in central `super_admins`, entirely separate from
any tenant's users.

```bash
docker exec hrm_web php artisan super-admin:create person@company.com \
  --name="Their Name" --role=owner        # owner|admin|support|billing
```

The password is generated and printed **once** if `--password=` is omitted.

> ⚠️ **Operator roles are not enforced at the route layer.** Any authenticated,
> active operator can reach essentially every panel action, including suspend
> and impersonate. `--role=support` does not currently restrict anything.
> Treat every operator account as fully privileged until that is fixed — see
> [09](09-known-issues-and-traps.md).

---

## Commercial exposure to flag

The HRM application is a **CodeCanyon** product. A CodeCanyon **Regular**
licence covers an application whose end users are not charged. Charging
customers for access requires an **Extended** licence, and one licence covers
one end product.

**VERIFIED 2026-10-08:** Stripe is in **test mode** and no real payment has
ever been taken, so the exposure is **prospective, not current**. That is good
news — it means this can be resolved before the first live charge rather than
after, which is the cheap moment to do it.

Whether the correct licence is needed, and who buys it, is a commercial
decision for whoever purchased the code, not an engineering one. It is recorded
here so that a new technical team does not discover it by accident on the day
they flip Stripe to live mode — see the go-live checklist in
[04](04-billing-subscriptions.md#billing-is-not-live-yet).

---

## Handover checklist

- [ ] Play App Signing status confirmed; signing-key decision made and recorded
- [ ] Keystore backed up offline in two places, verified openable
- [ ] `/srv/hrm-prod/.env` backed up to team-controlled storage
- [ ] New SSH keys issued; outgoing key removed from `authorized_keys`
- [ ] GitHub Actions deploy secrets re-created against the new key
- [ ] MySQL `root` and `kafaat` passwords rotated; `.env` updated; stack restarted
- [ ] Sanctum tokens revoked fleet-wide
- [ ] Hostinger (VPS + DNS), Firebase, Stripe, Play, Apple accounts transferred
- [ ] GitHub repository ownership transferred; collaborators audited
- [ ] `~/smart-solutions/` infra notes and `credentials.md` handed over
- [ ] New operator accounts created; outgoing author's operator account removed
- [ ] Licence position confirmed with the purchasing company
