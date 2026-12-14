#!/usr/bin/env bash
#
# Diff the LIVE single-tenant schema against the tenant baseline.
#
# Diff the live DATABASE, not database/sql/hrm_regular.sql: live is the vendor
# dump plus the designations orphan repair plus 11 module migrations plus
# whatever in-app updates have run.
#
# Read-only against hrm_prod. Creates and drops a scratch database.
set -euo pipefail

: "${MYSQL_ROOT_PASSWORD:?set MYSQL_ROOT_PASSWORD}"
MYSQL_CONTAINER="${MYSQL_CONTAINER:-tawseel_mysql}"
LIVE_DB="${LIVE_DB:-hrm_prod}"
SCRATCH="${SCRATCH:-diff_baseline}"
BASELINE="${BASELINE:-/srv/hrm-prod/src/database/schema/tenant-baseline.sql}"
OUT="${OUT:-/tmp}"

m()  { docker exec -i "$MYSQL_CONTAINER" mysql     -uroot -p"$MYSQL_ROOT_PASSWORD" "$@"; }
md() { docker exec    "$MYSQL_CONTAINER" mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" "$@"; }

# Normalise both sides through the SERVER, so the comparison is not
# text-vs-text (formatting differences would drown the real deltas).
norm() { sed -E 's/ AUTO_INCREMENT=[0-9]+//; /^\/\*!/d; /^--/d; /^$/d'; }

echo "==> live schema"
md --no-data --skip-comments --skip-set-charset --compact "$LIVE_DB" | norm > "$OUT/live.ddl"

echo "==> materialising baseline into $SCRATCH"
m -e "DROP DATABASE IF EXISTS \`$SCRATCH\`;
      CREATE DATABASE \`$SCRATCH\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
m "$SCRATCH" < "$BASELINE"
md --no-data --skip-comments --skip-set-charset --compact "$SCRATCH" | norm > "$OUT/baseline.ddl"

echo
echo "===================== DDL DIFF (baseline -> live) ====================="
diff -u "$OUT/baseline.ddl" "$OUT/live.ddl" || true

echo
echo "===================== TABLES ON ONE SIDE ONLY ========================="
m -N -B -e "
SELECT table_name,
       GROUP_CONCAT(table_schema ORDER BY table_schema) AS present_in
FROM information_schema.tables
WHERE table_schema IN ('$LIVE_DB','$SCRATCH') AND table_type='BASE TABLE'
GROUP BY table_name HAVING COUNT(DISTINCT table_schema) = 1
ORDER BY table_name;"

echo
echo "===================== COLUMN DIFFERENCES =============================="
m -N -B -e "
SELECT table_name, column_name,
       GROUP_CONCAT(CONCAT(table_schema,':',column_type,
                    ' null=',is_nullable,' def=',IFNULL(column_default,'~'))
                    ORDER BY table_schema SEPARATOR '  |  ')
FROM information_schema.columns
WHERE table_schema IN ('$LIVE_DB','$SCRATCH')
GROUP BY table_name, column_name
HAVING COUNT(*) = 1
    OR COUNT(DISTINCT CONCAT(column_type,is_nullable,IFNULL(column_default,'~'))) > 1
ORDER BY table_name, column_name;"

echo
echo "===================== INDEX DIFFERENCES ==============================="
m -N -B -e "
SELECT table_name, index_name, cols, GROUP_CONCAT(table_schema) AS present_in FROM (
  SELECT table_schema, table_name, index_name,
         GROUP_CONCAT(column_name ORDER BY seq_in_index) AS cols
  FROM information_schema.statistics
  WHERE table_schema IN ('$LIVE_DB','$SCRATCH')
  GROUP BY table_schema, table_name, index_name
) x
GROUP BY table_name, index_name, cols
HAVING COUNT(*) = 1
ORDER BY table_name, index_name;"

echo
echo "==> dropping $SCRATCH"
m -e "DROP DATABASE \`$SCRATCH\`;"

cat <<'NOTE'

EXPECTED deltas (see RUNBOOK "Known schema delta"):
  * companies LOSES company_uid / subdomain / is_subscription  -> lift the
    values up into the tenant id, domains.domain and the central subscription
  * users GAINS users_email_unique  -> must already be satisfiable (preflight 1)
  * module tables present in baseline but absent from live for DISABLED addons
    -> fine, they arrive empty
  * migrations: baseline seeds NO rows, live has ~11  -> carry live across
NOTE
