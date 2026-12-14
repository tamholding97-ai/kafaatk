#!/usr/bin/env python3
"""
Build the DB-per-tenant baseline schema from the single-tenant dump.

Transformations (all logged to a report):
  1. Drop SaaS-only columns from `companies` (they move up to central `tenants`)
  2. Add UNIQUE(email) on users              (now safe: one company per DB)
  3. Emit a seed of reference + default data, in FK dependency order
  4. Blank demo contact details so no fake data ships to a real tenant

`company_id` is deliberately KEPT.

Isolation comes from the database boundary, not from that column - inside a
tenant database every row is company 1, so the scope predicate is a tautology.
It stays because removing it would mean editing ~40 call sites across core and
the paid addon modules, and because 10 addon migrations re-create the column
via `$table->foreignId('company_id')->constrained('companies')` - so any addon
install or update would reintroduce it and break a stripped schema. Keeping one
single-valued column is far cheaper than fighting that forever.

Never destructive: reads the dump, writes new files.
"""
import re
import sys
from pathlib import Path

SRC = Path(sys.argv[1])
OUT_SCHEMA = Path(sys.argv[2])
OUT_SEED = Path(sys.argv[3])

# Seed data every NEW tenant needs. Everything else in the dump is demo data
# or is created by the provisioning job (company profile, branch, first admin).
SEED_WHITELIST = {
    "countries", "languages", "date_formats", "settings", "brand_settings",
    "integrations", "integration_settings", "weekends", "leave_types",
    "roles", "role_wise_permissions",
    # `branches` is included deliberately: languages/weekends/leave_types carry
    # a NOT NULL branch_id FK, so a branch must exist for the seed to load.
    # The dump's row is already 'Head Office' with is_main=1 - the correct
    # default. Provisioning overwrites it with the tenant's real details.
    "branches",
    "companies",
}

# Demo contact data that must never ship to a real tenant. Columns listed here
# are forced to NULL in the generated seed.
SEED_BLANK_COLS = {
    "branches": {"address", "phone", "email"},
    "companies": {
        "name", "company_name", "email", "phone",
        "total_employee", "business_type", "trade_licence_number",
    },
}

# Key/value rows whose value is rewritten in the generated seed, so every NEW
# tenant starts on the Kafaat brand instead of the vendor's purple demo theme.
#
# The logo/favicon values are deliberately ROOT-RELATIVE PATHS, not the
# {"disk":..,"files":[..]} JSON the uploader produces. globalSetting() returns a
# non-JSON value verbatim, so "/assets/..." renders against whatever host the
# request arrived on - which is what makes the same seed correct for every
# tenant subdomain, and what lets the logo appear on the UNAUTHENTICATED login
# page (route('tenant.file') requires a session and would redirect an <img> to
# the login screen).
#
# Colours sampled from the supplied artwork in /logo:
#   #0E6E56 primary, #1E9E75 accent, #5DC9A4 mint, #E0F4ED pale mint.
SEED_ROW_OVERRIDES = {
    "brand_settings": {
        "match": "key",
        "target": "value",
        "values": {
            "web_primary_color": "#0E6E56",
            "web_secondary_color": "#1E9E75",
            "web_button_primary": "#0E6E56",
            "logo": "/assets/images/brand/kafaat-logo.png",
            "logo_white": "/assets/images/brand/kafaat-logo-white.png",
            "favicon": "/assets/images/brand/favicon.png",

            # The vendor dump ships its OWN identity in brand_settings -
            # "TrustedHRM", yourmail@yourdomain.com, a fake US street address and
            # marketing copy. SEED_BLANK_COLS already scrubs the equivalent
            # demo data from `companies`, but brand_settings was missed, so
            # every real customer's workspace displayed another company's name
            # and contact details.
            #
            # Emptied here and filled in per tenant by
            # TenantProvisioner::applyCompanyBranding() from the signup details.
            "company_name": "",
            "company_description": "",
            "company_phone": "",
            "company_email": "",
            "company_address": "",
            "meta_title": "",
            "meta_description": "",
            "meta_keywords": "",
        },
    },
}

# Permissions the platform adds on top of what the vendor dump ships.
#
# The self-service billing screen is a Kafaat feature, so no role in the
# original product grants it. Without this the workspace administrator of a
# BRAND NEW tenant gets a 403 on their own billing page - the permission exists
# in the catalogue and is held by nobody.
#
# Appended to the roles listed here rather than to every role: an ordinary
# employee has no business changing the company's plan or cancelling it.
SEED_ROLE_PERMISSIONS_ADD = {
    1: ["billing_read", "billing_manage"],   # Super admin
}

# The dump emits INSERTs alphabetically, which violates FK order (e.g.
# role_wise_permissions before roles). Emit in dependency order instead so the
# seed loads with FOREIGN_KEY_CHECKS left ON - that way loading it is itself a
# referential-integrity test.
SEED_ORDER = [
    "countries",
    "companies",
    "branches",
    "roles",
    "role_wise_permissions",
    "settings",
    "brand_settings",
    "integrations",
    "integration_settings",
    "date_formats",
    "languages",
    "leave_types",
    "weekends",
]

# SaaS-level columns that move up into the central `tenants` record.
COMPANIES_DROP_COLS = {"company_uid", "subdomain", "is_subscription"}

# Columns to remove from seed INSERTs (they no longer exist on the table).
SEED_DROP_COLS = {"companies": COMPANIES_DROP_COLS}

report = {"cols": [], "keys": [], "fks": [], "seed_cols": [], "skipped_seed": [],
          "added": [], "blanked": [], "overridden": []}


def split_top_level(s):
    """Split a SQL tuple body on top-level commas, respecting quotes/escapes."""
    parts, buf, i, depth = [], [], 0, 0
    in_str = False
    while i < len(s):
        c = s[i]
        if in_str:
            buf.append(c)
            if c == "\\":
                if i + 1 < len(s):
                    buf.append(s[i + 1])
                    i += 2
                    continue
            elif c == "'":
                in_str = False
        else:
            if c == "'":
                in_str = True
                buf.append(c)
            elif c == "(":
                depth += 1
                buf.append(c)
            elif c == ")":
                depth -= 1
                buf.append(c)
            elif c == "," and depth == 0:
                parts.append("".join(buf))
                buf = []
            else:
                buf.append(c)
        i += 1
    parts.append("".join(buf))
    return parts


def strip_col_from_insert(stmt, table):
    """Remove company_id column + its value from an INSERT statement."""
    m = re.match(r"(INSERT INTO `[^`]+` \()(.*?)(\) VALUES\s*)(.*)", stmt, re.S)
    if not m:
        return stmt, False
    head, collist, mid, values = m.groups()
    cols = [c.strip() for c in collist.split(",")]

    # `cols` is filtered by keep[] below, but blank_idx and the row overrides
    # are both indexed against the ORIGINAL column order, so keep a copy.
    cols_original = list(cols)

    # Columns removed from the table itself (companies' SaaS columns) must also
    # leave the INSERT, or the seed fails with "Unknown column in field list".
    drop_names = SEED_DROP_COLS.get(table, set())
    drop_idx = {i for i, c in enumerate(cols) if c.strip("`") in drop_names}
    for i in sorted(drop_idx):
        report["cols"].append(f"{table}.{cols[i].strip('`')} (seed)")

    # Demo values forced to NULL, indexed against the ORIGINAL column list.
    blank_idx = set()
    for bc in SEED_BLANK_COLS.get(table, set()):
        if f"`{bc}`" in cols:
            blank_idx.add(cols.index(f"`{bc}`"))
            report["blanked"].append(f"{table}.{bc}")

    keep = [i for i in range(len(cols)) if i not in drop_idx]
    cols = [cols[i] for i in keep]

    # Rewrite each VALUES tuple, dropping element `idx`.
    out, i, n = [], 0, len(values)
    while i < n:
        if values[i] == "(":
            depth, j, in_str = 1, i + 1, False
            while j < n and depth:
                c = values[j]
                if in_str:
                    if c == "\\":
                        j += 2
                        continue
                    if c == "'":
                        in_str = False
                elif c == "'":
                    in_str = True
                elif c == "(":
                    depth += 1
                elif c == ")":
                    depth -= 1
                j += 1
            body = values[i + 1:j - 1]
            vals = split_top_level(body)
            for bi in blank_idx:
                if bi < len(vals):
                    vals[bi] = "NULL"

            # Row-level value rewrites (branding defaults). Indexed against the
            # ORIGINAL column list, like blank_idx, because keep[] has not been
            # applied yet.
            if table == "role_wise_permissions":
                cols_plain = [c.strip("`") for c in cols_original]
                ri = cols_plain.index("role_id") if "role_id" in cols_plain else None
                pi = cols_plain.index("permissions") if "permissions" in cols_plain else None

                if ri is not None and pi is not None and ri < len(vals) and pi < len(vals):
                    role_id = int(vals[ri].strip().strip("'"))
                    extra = SEED_ROLE_PERMISSIONS_ADD.get(role_id)

                    if extra:
                        raw = vals[pi].strip()
                        # The value is a SQL-quoted JSON array with escaped
                        # quotes: '[\"a\", \"b\"]'. Appending textually keeps
                        # that escaping intact without decoding and re-encoding
                        # the whole 400-entry list.
                        end = raw.rfind("]")
                        if end != -1:
                            add = ", ".join('\\"%s\\"' % k for k in extra)
                            already = all(('\\"%s\\"' % k) in raw for k in extra)
                            if not already:
                                vals[pi] = raw[:end] + ", " + add + raw[end:]
                                report["overridden"].append(
                                    "role_wise_permissions.role_%d += %s" % (role_id, ",".join(extra))
                                )

            ov = SEED_ROW_OVERRIDES.get(table)
            if ov:
                mi = cols_original.index(f"`{ov['match']}`") if f"`{ov['match']}`" in cols_original else None
                ti = cols_original.index(f"`{ov['target']}`") if f"`{ov['target']}`" in cols_original else None
                if mi is not None and ti is not None and mi < len(vals) and ti < len(vals):
                    key = vals[mi].strip().strip("'")
                    if key in ov["values"]:
                        vals[ti] = "'" + ov["values"][key].replace("'", "\\'") + "'"
                        report["overridden"].append(f"{table}.{key}")
            vals = [vals[i] for i in keep if i < len(vals)]
            out.append("(" + ",".join(v.strip() for v in vals) + ")")
            i = j
        else:
            out.append(values[i])
            i += 1
    report["seed_cols"].append(table)
    return head + ", ".join(cols) + mid + "".join(out), True


text = SRC.read_text()
# Statements are separated by ";\n" at end of line.
raw_stmts = re.split(r";\s*\n", text)

schema_out, seed_by_table = [], {}

def strip_banner(chunk):
    """Split leading `--` comment / blank lines from the actual statement."""
    lines = chunk.split("\n")
    i = 0
    while i < len(lines) and (not lines[i].strip() or lines[i].lstrip().startswith(("--", "/*"))):
        i += 1
    return "\n".join(lines[:i]), "\n".join(lines[i:]).strip()


for stmt in raw_stmts:
    banner, s = strip_banner(stmt)
    if not s:
        continue

    # ---------------- CREATE TABLE ----------------
    if s.startswith("CREATE TABLE"):
        table = re.search(r"CREATE TABLE `([^`]+)`", s).group(1)
        lines = s.split("\n")
        kept = []
        for ln in lines:
            stripped = ln.strip()
            if table == "companies":
                mcol = re.match(r"^`([^`]+)`", stripped)
                if mcol and mcol.group(1) in COMPANIES_DROP_COLS:
                    report["cols"].append(f"companies.{mcol.group(1)}")
                    continue
            kept.append(ln)
        # repair trailing comma on the final column line
        for i in range(len(kept) - 1, -1, -1):
            if kept[i].strip().startswith(")"):
                continue
            kept[i] = re.sub(r",\s*$", "", kept[i])
            break
        schema_out.append("\n".join(kept) + ";")
        continue

    # ---------------- ALTER TABLE ----------------
    if s.startswith("ALTER TABLE"):
        table = re.search(r"ALTER TABLE `([^`]+)`", s).group(1)
        lines = s.split("\n")
        kept = []
        for ln in lines:
            if table == "companies" and any(c in ln for c in COMPANIES_DROP_COLS):
                if "KEY" in ln:
                    report["keys"].append(f"companies({ln.strip()[:40]})")
                    continue
            kept.append(ln)
        if len(kept) <= 1:
            continue  # whole ALTER was company_id-only
        # repair clause terminators
        for i in range(len(kept) - 1, 0, -1):
            kept[i] = re.sub(r",\s*$", "", kept[i])
            break
        body = "\n".join(kept)
        # add UNIQUE(email) to users now that one DB == one company
        if table == "users" and "ADD PRIMARY KEY" in body:
            body = body.rstrip() + ",\n  ADD UNIQUE KEY `users_email_unique` (`email`)"
            report["added"].append("users: UNIQUE(email)")
        schema_out.append(body + ";")
        continue

    # ---------------- INSERT ----------------
    if s.startswith("INSERT INTO"):
        table = re.search(r"INSERT INTO `([^`]+)`", s).group(1)
        if table not in SEED_WHITELIST:
            report["skipped_seed"].append(table)
            continue
        new_stmt, _ = strip_col_from_insert(s, table)
        seed_by_table[table] = new_stmt + ";"
        continue

    # ---------------- other (SET/START TRANSACTION/comments) ----------------
    if s.startswith(("SET ", "START TRANSACTION", "COMMIT", "/*", "--")):
        schema_out.append(s + ";" if not s.startswith(("--", "/*")) else s)

header = (
    "-- TENANT BASELINE SCHEMA (database-per-tenant)\n"
    "-- Generated from database/sql/hrm_regular.sql\n"
    "-- company_id removed: one company per database.\n"
    "-- DO NOT EDIT BY HAND - regenerate via scripts/build_tenant_schema.py\n\n"
    "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n"
)
footer = "\nSET FOREIGN_KEY_CHECKS=1;\n"

missing = [t for t in seed_by_table if t not in SEED_ORDER]
if missing:
    sys.exit(f"ERROR: seed table(s) not in SEED_ORDER: {missing}")
seed_out = [seed_by_table[t] for t in SEED_ORDER if t in seed_by_table]

# ---------------------------------------------------------------------------
# Tables the PLATFORM adds on top of the vendor's product.
#
# These do not exist in hrm_regular.sql, so they cannot be derived from it. They
# are appended here because a new workspace is built from this baseline and
# provisioning never runs pending migrations - a platform table that lived only
# as a migration would therefore exist on every EXISTING tenant (via
# tenants:migrate-all) and on no NEW one.
#
# Each has a matching migration under database/migrations/tenant/, guarded with
# Schema::hasTable(), so the two routes cannot collide.
# ---------------------------------------------------------------------------
PLATFORM_TABLES = """
-- Device tokens for push. See database/migrations/tenant/*_create_user_devices_table.php
-- for why this is per-tenant: it is where cross-tenant push isolation lives.
CREATE TABLE `user_devices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `token` varchar(512) NOT NULL,
  `platform` varchar(16) DEFAULT NULL,
  `app_version` varchar(32) DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_devices_token_unique` (`token`),
  KEY `user_devices_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""

PLATFORM_TABLES += """
-- Per-category push preferences. OPT-OUT: a row exists only when a category is
-- switched OFF, so a new employee gets everything without seeded rows.
CREATE TABLE `notification_preferences` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `category` varchar(32) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_preferences_user_id_category_unique` (`user_id`,`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""

schema_out.append(PLATFORM_TABLES.strip())
report["added"].append("user_devices, notification_preferences (platform tables)")

OUT_SCHEMA.write_text(header + "\n\n".join(schema_out) + footer)
OUT_SEED.write_text(
    "-- TENANT BASELINE SEED (reference + default config only; no demo employees)\n"
    "-- company_id stripped. Emitted in FK dependency order and loaded with\n"
    "-- FOREIGN_KEY_CHECKS ON, so loading this file is itself an integrity test.\n"
    "-- The company profile and first admin user are created by the provisioning\n"
    "-- job; the 'Head Office' branch here exists because languages/weekends/\n"
    "-- leave_types carry a NOT NULL branch_id FK.\n\n"
    "SET NAMES utf8mb4;\n\n" + "\n\n".join(seed_out) + "\n"
)

print("=== TRANSFORMATION REPORT ===")
print(f"company_id columns dropped : {len(report['cols'])}")
print(f"  tables: {', '.join(sorted(set(c for c in report['cols'] if '.' not in c)))}")
print(f"  companies SaaS cols      : {', '.join(sorted(c for c in report['cols'] if c.startswith('companies.')))}")
print(f"company_id KEYs dropped    : {len(report['keys'])}")
print(f"company_id FKs dropped     : {len(report['fks'])}")
print(f"seed INSERTs rewritten     : {len(set(report['seed_cols']))} -> {', '.join(sorted(set(report['seed_cols'])))}")
print(f"seed tables kept           : {len(seed_out)}")
print(f"demo/provisioned seed skipped: {', '.join(sorted(set(report['skipped_seed'])))}")
print(f"added                      : {', '.join(report['added'])}")
print(f"demo values blanked        : {', '.join(sorted(set(report['blanked']))) or 'none'}")
print(f"branding defaults applied  : {', '.join(sorted(set(report['overridden']))) or 'none'}")
print(f"seed emit order            : {' -> '.join(t for t in SEED_ORDER if t in seed_by_table)}")
print(f"\nschema stmts: {len(schema_out)}   seed stmts: {len(seed_out)}")
