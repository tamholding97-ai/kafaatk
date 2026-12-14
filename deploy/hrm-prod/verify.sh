#!/usr/bin/env bash
#
# Post-cutover verification. Safe to run repeatedly; read-only over HTTP, and
# the artisan calls are dry-runs except the backup drill.
set -uo pipefail

ROOT="${TENANCY_ROOT_DOMAIN:-kafaatk.com}"
TENANT="${1:?usage: verify.sh <tenant-label>}"
SPA="app.$ROOT"

ok()   { printf '  \033[32mOK\033[0m   %s\n' "$1"; }
bad()  { printf '  \033[31mFAIL\033[0m %s\n' "$1"; }
code() { curl -s -o /dev/null -w '%{http_code}' -m 20 "$1"; }

echo "== central =="
curl -s "https://$ROOT/central-info"   | head -c 300; echo
curl -s "https://$ROOT/central-health" | head -c 300; echo

echo "== tenant reachable =="
c=$(code "https://$TENANT.$ROOT/up")
[ "$c" = "200" ] && ok "https://$TENANT.$ROOT/up -> 200" || bad "/up -> $c"

echo "== wildcard TLS covers an arbitrary subdomain =="
# A TLS error means the certificate does not cover the wildcard. A 404 means
# TLS worked and the app failed CLOSED, which is the designed behaviour.
c=$(code "https://nonexistent-workspace-probe.$ROOT/")
if [ "$c" = "404" ]; then ok "unknown workspace -> 404 (TLS fine, fails closed)"
elif [ "$c" = "000" ]; then bad "TLS handshake failed -> wildcard cert missing"
else bad "unknown workspace -> $c (expected 404)"; fi

echo "== router priority: the SPA host must NOT reach Laravel =="
if curl -s -m 20 "https://$SPA/" | grep -q flutter_bootstrap; then
  ok "$SPA serves the SPA"
else
  bad "$SPA is NOT serving the SPA - check router priorities (spa 3000 > hrm 1000)"
fi

echo "== CanvasKit is self-hosted =="
n=$(curl -s -m 20 "https://$SPA/flutter_bootstrap.js" | grep -c gstatic)
[ "$n" = "0" ] && ok "no gstatic reference" || bad "$n gstatic references (rebuild with --no-web-resources-cdn)"

echo "== CORS on the path the SPA actually uses =="
hdrs=$(curl -si -m 20 -X OPTIONS "https://$TENANT.$ROOT/api/v1/login" \
  -H "Origin: https://$SPA" \
  -H 'Access-Control-Request-Method: POST' \
  -H 'Access-Control-Request-Headers: authorization,content-type')
echo "$hdrs" | grep -qi "access-control-allow-origin: https://$SPA" \
  && ok "allow-origin pinned to https://$SPA" \
  || bad "allow-origin not pinned (got: $(echo "$hdrs" | grep -i access-control-allow-origin | tr -d '\r'))"

echo "== KNOWN ISSUE: uploaded files need a bearer token to work =="
# Expect 401/403, NOT a 302 to /. A 302 means routes/web.php is still on the
# bare `auth` guard and every image in the SPA will be broken.
c=$(code "https://$TENANT.$ROOT/files/uploads/probe-does-not-exist.png")
[ "$c" = "302" ] && bad "/files/* still session-only (302) - apply the auth:web,sanctum change" \
                 || ok "/files/* not redirecting guests (got $c)"

echo "== stancl's unauthenticated asset route must stay closed =="
c=$(code "https://$TENANT.$ROOT/tenancy/assets/uploads/anything")
[ "$c" = "404" ] && ok "tenancy/assets -> 404" || bad "tenancy/assets -> $c (expected 404)"

cat <<'NOTE'

Then, on the box:
  docker compose exec -T web php artisan tenants:migrate-all --dry-run   # 0 pending
  docker compose exec -T web php artisan tenants:sync-routes --dry-run
  docker compose exec -T web php artisan platform:health                 # exit 0
  docker compose exec -T web php artisan tenants:backup --tenant=<id>
  docker compose exec -T web php artisan tenants:restore-drill <id>      # the real proof

Do NOT run scripts/verify_storage.php or verify_routing.php in production -
they reference acme/globex fixtures and write probe files into tenant storage.
NOTE
