#!/bin/bash
# End-to-end test of TenantProvisioner against a live MySQL.
# Everything here is disposable: a throwaway network, container and databases.
set -u
APP="/Users/ahmedhabeeb/attendance system/Web/source_code"
NET=hrm-prov-net
DB=hrm-prov-mysql

cleanup() {
  docker rm -f $DB >/dev/null 2>&1
  docker network rm $NET >/dev/null 2>&1
}
cleanup

docker network create $NET >/dev/null 2>&1
docker run -d --name $DB --network $NET \
  -e MYSQL_ROOT_PASSWORD=test \
  -e MYSQL_DATABASE=kafaat_central \
  mysql:8.0 >/dev/null 2>&1 || { echo "FAIL: mysql start"; exit 1; }

echo "waiting for mysql..."
# Poll over TCP from ANOTHER container on the network. `docker exec mysql ...`
# connects via the local socket, which the entrypoint's temporary init server
# accepts before the real server listens on 3306 - a false positive that lets
# the test start too early and fail with "Connection refused".
READY=0
for i in $(seq 1 120); do
  if docker run --rm --network $NET mysql:8.0 \
       mysql -h $DB -uroot -ptest -e "SELECT 1" kafaat_central >/dev/null 2>&1; then
    echo "mysql ready (~${i} polls)"; READY=1; break
  fi
  sleep 1
done
[ "$READY" = "1" ] || { echo "FAIL: mysql never ready"; cleanup; exit 1; }

# php image with pdo_mysql
echo "=== building php image ==="
docker build -q -t hrm-php-test - <<'DOCKER' >/dev/null 2>&1
FROM php:8.3-cli
RUN docker-php-ext-install pdo_mysql >/dev/null 2>&1
DOCKER
echo "php image ready"

run_artisan() {
  docker run --rm --network $NET -v "$APP":/app -w /app \
    -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    -e APP_ENV=testing \
    -e DB_CONNECTION=central \
    -e CENTRAL_DB_HOST=$DB -e CENTRAL_DB_PORT=3306 \
    -e CENTRAL_DB_DATABASE=kafaat_central \
    -e CENTRAL_DB_USERNAME=root -e CENTRAL_DB_PASSWORD=test \
    -e TENANT_DB_HOST=$DB -e TENANT_DB_PORT=3306 \
    -e TENANT_DB_USERNAME=root -e TENANT_DB_PASSWORD=test \
    -e CACHE_STORE=array -e SESSION_DRIVER=array -e QUEUE_CONNECTION=sync \
    hrm-php-test php artisan "$@" 2>&1
}

q() { docker exec $DB mysql -uroot -ptest -N -B -e "$1" 2>/dev/null; }

echo ""
echo "=== 1. central migrations ==="
# --path is required: module service providers auto-register their own
# migrations, which are TENANT migrations. A bare `migrate` would try to build
# module tables (performances, awards, ...) in the central database, where the
# `users` table they reference does not exist.
run_artisan migrate --force --database=central \
  --path=database/migrations 2>&1 | tail -15

echo ""
echo "=== 2. provision tenant acme ==="
run_artisan tenant:provision acme \
  --company="Acme Industrial" --email=hr@acme.test --phone=0500000001 \
  --branch="Riyadh HQ" --admin-name="Acme Admin" --admin-email=admin@acme.test | tail -8

echo ""
echo "=== 3. provision tenant globex ==="
run_artisan tenant:provision globex \
  --company="Globex Corp" --email=hr@globex.test \
  --admin-name="Globex Admin" --admin-email=admin@globex.test | tail -8

echo ""
echo "=== 4. VERIFY two isolated databases ==="
echo "databases:      $(q "SHOW DATABASES LIKE 'tenant_%'" | tr '\n' ' ')"
echo "acme tables:    $(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='tenant_acme'")"
echo "globex tables:  $(q "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='tenant_globex'")"
echo "acme company:   $(q "SELECT CONCAT(company_name,' / ',IFNULL(email,'-')) FROM tenant_acme.companies")"
echo "globex company: $(q "SELECT CONCAT(company_name,' / ',IFNULL(email,'-')) FROM tenant_globex.companies")"
echo "acme branch:    $(q "SELECT CONCAT(name,' / ',IFNULL(email,'-')) FROM tenant_acme.branches")"
echo "globex branch:  $(q "SELECT CONCAT(name,' / ',IFNULL(email,'-')) FROM tenant_globex.branches")"
echo "acme users:     $(q "SELECT GROUP_CONCAT(email) FROM tenant_acme.users")"
echo "globex users:   $(q "SELECT GROUP_CONCAT(email) FROM tenant_globex.users")"
echo "acme pw hashed: $(q "SELECT IF(password LIKE '\$2y\$%','yes','NO') FROM tenant_acme.users LIMIT 1")"
echo "acme countries: $(q "SELECT COUNT(*) FROM tenant_acme.countries")"
echo "acme attendance:$(q "SELECT COUNT(*) FROM tenant_acme.attendances")"

echo ""
echo "=== 5. ISOLATION: acme user must NOT exist in globex ==="
echo "globex has admin@acme.test? $(q "SELECT COUNT(*) FROM tenant_globex.users WHERE email='admin@acme.test'") (expect 0)"
echo "acme has admin@globex.test? $(q "SELECT COUNT(*) FROM tenant_acme.users WHERE email='admin@globex.test'") (expect 0)"

echo ""
echo "=== 6. FAIL CLOSED: invalid identifier must be refused ==="
run_artisan tenant:provision "Bad-ID; DROP DATABASE x" --admin-email=x@y.test | tail -3

echo ""
echo "=== 7. FAIL CLOSED: re-provisioning an existing tenant must be refused ==="
run_artisan tenant:provision acme --admin-email=dupe@acme.test | tail -3

echo ""
echo "=== 8. data still intact after refused re-provision ==="
echo "acme users: $(q "SELECT GROUP_CONCAT(email) FROM tenant_acme.users") (expect only admin@acme.test)"

echo ""
echo "=== 9. central tables created ==="
q "SELECT table_name FROM information_schema.tables WHERE table_schema='kafaat_central' ORDER BY table_name" | tr '\n' ' '
echo ""

cleanup
echo "=== cleaned up ==="
