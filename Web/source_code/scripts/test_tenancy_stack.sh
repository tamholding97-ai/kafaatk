#!/bin/bash
# Full stancl/tenancy stack verification against a disposable MySQL.
set -u
APP="/Users/ahmedhabeeb/attendance system/Web/source_code"

NET=hrm-ten-net
DB=hrm-ten-mysql

cleanup() { docker rm -f $DB >/dev/null 2>&1; docker network rm $NET >/dev/null 2>&1; }
cleanup
docker network create $NET >/dev/null 2>&1
docker run -d --name $DB --network $NET \
  -e MYSQL_ROOT_PASSWORD=test -e MYSQL_DATABASE=kafaat_central mysql:8.0 >/dev/null 2>&1

echo "waiting for mysql..."
# Poll over TCP from ANOTHER container on the network. `docker exec mysql ...`
# connects via the local socket, which the entrypoint's temporary init server
# accepts before the real server listens on 3306 - a false positive that lets
# the test start too early and fail with "Connection refused".
READY=0
for i in $(seq 1 120); do
  if docker run --rm --network $NET mysql:8.0 \
       mysql -h $DB -uroot -ptest -e "SELECT 1" kafaat_central >/dev/null 2>&1; then
    echo "ready (~${i} polls)"; READY=1; break
  fi
  sleep 1
done
[ "$READY" = "1" ] || { echo "FAIL: mysql never accepted TCP"; docker logs --tail 20 $DB; cleanup; exit 1; }

# Everything the run emits, kept so the verdict at the end can inspect it for
# fatals as well as for FAIL lines.
LOG="${TMPDIR:-/tmp}/kafaat-suite-$$.log"
: > "$LOG"

run() {
  docker run --rm --network $NET -v "$APP":/app -w /app --user "$(id -u):$(id -g)" -e HOME=/tmp \
    -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= -e APP_ENV=testing -e APP_DEBUG=true \
    -e DB_CONNECTION=central \
    -e CENTRAL_DB_HOST=$DB -e CENTRAL_DB_DATABASE=kafaat_central \
    -e CENTRAL_DB_USERNAME=root -e CENTRAL_DB_PASSWORD=test \
    -e TENANT_DB_HOST=$DB -e TENANT_DB_USERNAME=root -e TENANT_DB_PASSWORD=test \
    -e TENANCY_ROOT_DOMAIN=kafaatk.com \
    -e CACHE_STORE=database -e SESSION_DRIVER=array -e QUEUE_CONNECTION=database \
    hrm-php-test "$@" 2>&1 | tee -a "$LOG"
}

echo ""
echo "=== central migrations ==="
run php artisan migrate:central --force | tail -18

echo ""

# The database cache store needs its table; it is not part of the central
# migrations because the cache is infrastructure, not tenant data.
run php artisan tinker --execute='
Schema::connection("central")->hasTable("cache") || Schema::connection("central")->create("cache", function($t){
    $t->string("key")->primary(); $t->mediumText("value"); $t->integer("expiration");
});
echo "cache table ready".PHP_EOL;' | tail -1

run php artisan tinker /app/scripts/verify_tenancy.php

run php artisan tinker /app/scripts/verify_routing.php

run php artisan tinker /app/scripts/verify_app_compat.php

# Can an employee always get out of a break? Two were locked out of the app
# entirely by a break the server would not close.
run php artisan tinker /app/scripts/verify_break_escape.php

run php artisan tinker /app/scripts/verify_jobs.php

run php artisan tinker /app/scripts/verify_scheduler.php

run php artisan tinker /app/scripts/verify_broadcasting.php

run php artisan tinker /app/scripts/verify_storage.php

run php artisan tinker /app/scripts/verify_integration_config.php

run php artisan tinker /app/scripts/verify_signup.php

run php artisan tinker /app/scripts/verify_isolation_matrix.php

run php artisan tinker /app/scripts/verify_subscriptions.php

run php artisan tinker /app/scripts/verify_plan_limits.php

run php artisan tinker /app/scripts/verify_admin_panel.php

run php artisan tinker /app/scripts/verify_console.php

run php artisan tinker /app/scripts/verify_payment_settings.php

run php artisan tinker /app/scripts/verify_stripe.php

run php artisan tinker /app/scripts/verify_renewals.php

run php artisan tinker /app/scripts/verify_lockout.php

run php artisan tinker /app/scripts/verify_tenant_billing.php

run php artisan tinker /app/scripts/verify_company_qr.php

run php artisan tinker /app/scripts/verify_mail.php

run php artisan tinker /app/scripts/verify_push.php

run php artisan tinker /app/scripts/verify_gateway_and_ui.php

echo ""
echo "=== databases created ==="
docker exec $DB mysql -uroot -ptest -N -B -e "SHOW DATABASES" 2>/dev/null | tr '\n' ' '
echo ""
cleanup
echo "=== cleaned up ==="

# ---------------------------------------------------------------------------
# Verdict.
#
# Counting PASS/FAIL lines is not enough on its own. A PHP fatal - a class that
# will not load, a missing method - aborts the script mid-run and emits NEITHER
# a PASS nor a FAIL line, so the remaining checks silently never execute and the
# tally still reads "FAIL: 0". That happened: a typed property clashing with an
# inherited one took out an entire verification file and the run still looked
# clean, just with fewer PASSes than the run before.
#
# So a fatal, an uncaught exception or a PHP parse error is an explicit failure,
# and the exit status reflects it.
# ---------------------------------------------------------------------------
FAILED=$(grep -cE '^  FAIL' "$LOG" 2>/dev/null || true)

# Text-matching for exceptions is not sufficient and was already proven so.
#
# The first version grepped for "Fatal error" / "Uncaught". A verification file
# then died on an uncaught Illuminate\Database\QueryException, which tinker
# renders as a formatted block matching NONE of those strings - so the run
# reported "0 failed, 0 fatals" while an entire file had stopped a third of the
# way through. Twice now a green verdict has hidden an abort.
#
# COMPLETENESS is the reliable signal instead: every verify_*.php ends by
# printing its own terminal line. Count the files invoked, count the terminal
# lines that came back, and any shortfall means a file started and never
# finished - whatever the reason, and whatever it printed on the way out.
INVOKED=$(grep -cE '^run php artisan tinker /app/scripts/verify_' "$0" 2>/dev/null || echo 0)
#
# Every verify_*.php ends with one of these. verify_app_compat.php words its
# own differently ("APP IS COMPATIBLE..."), which the first version of this
# pattern missed - reporting a false abort for a file that had run perfectly.
# Listed explicitly so adding a file with new wording fails loudly here rather
# than being silently uncounted.
TERMINAL='CHECKS PASSED|CHECK\(S\) FAILED|APP IS COMPATIBLE|INCOMPATIBILITY\(IES\) FOUND|A BREAK CAN ALWAYS BE ESCAPED|AN EMPLOYEE CAN BE LOCKED OUT'
COMPLETED=$(grep -cE "$TERMINAL" "$LOG" 2>/dev/null || echo 0)
ABORTED=$(( INVOKED - COMPLETED ))
[ "$ABORTED" -lt 0 ] && ABORTED=0

# Kept as a secondary signal: names the reason when there is one.
FATAL=$(grep -icE 'PHP Fatal error|Fatal error:|Uncaught (Exception|Error|TypeError)|Parse error' "$LOG" 2>/dev/null || true)

echo ""
echo "=== verdict ==="
echo "  checks passed  : $(grep -cE '^  PASS' "$LOG" 2>/dev/null || echo 0)"
echo "  checks failed  : ${FAILED:-0}"
echo "  files invoked  : ${INVOKED:-0}"
echo "  files completed: ${COMPLETED:-0}"

if [ "${ABORTED:-0}" -gt 0 ]; then
  echo ""
  echo "  ${ABORTED} VERIFICATION FILE(S) ABORTED before finishing."
  echo "  The pass count above is INCOMPLETE - it is not a clean run."
  echo ""
  echo "  What the log says went wrong:"
  grep -iE 'Exception|Fatal error:|Uncaught |Parse error' "$LOG" | head -6 | sed 's/^/    /'
fi

[ "${FAILED:-0}" -eq 0 ] && [ "${ABORTED:-0}" -eq 0 ]
