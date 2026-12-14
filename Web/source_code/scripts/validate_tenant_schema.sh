#!/bin/bash
# Load the generated tenant baseline into a throwaway MySQL 8 and validate.
# Disposable local container only - never touches any real database.
set -u
SRC="/Users/ahmedhabeeb/attendance system/Web/source_code/database/schema"
C=hrm-tenant-test

docker rm -f $C >/dev/null 2>&1
docker run -d --name $C \
  -e MYSQL_ROOT_PASSWORD=test \
  -e MYSQL_DATABASE=tenant_acme \
  mysql:8.0 >/dev/null 2>&1 || { echo "FAIL: container start"; exit 1; }

echo "waiting for mysql..."
# NOTE: mysqladmin ping answers during the entrypoint's temporary init server,
# before the root password exists. Poll with a real authenticated query instead.
READY=0
for i in $(seq 1 120); do
  if docker exec $C mysql -uroot -ptest -e "SELECT 1" tenant_acme >/dev/null 2>&1; then
    echo "mysql ready after ${i}s"; READY=1; break
  fi
  sleep 1
done
[ "$READY" = "1" ] || { echo "FAIL: mysql never became ready"; docker logs --tail 20 $C; docker rm -f $C >/dev/null 2>&1; exit 1; }

echo "=== LOAD SCHEMA ==="
docker exec -i $C mysql -uroot -ptest tenant_acme < "$SRC/tenant-baseline.sql" 2>&1 | grep -v "Using a password" | head -20
SCHEMA_RC=${PIPESTATUS[0]}
echo "schema exit=$SCHEMA_RC"

echo "=== LOAD SEED ==="
docker exec -i $C mysql -uroot -ptest tenant_acme < "$SRC/tenant-baseline-seed.sql" 2>&1 | grep -v "Using a password" | head -20
SEED_RC=${PIPESTATUS[0]}
echo "seed exit=$SEED_RC"

echo "=== VERIFY ==="
docker exec $C mysql -uroot -ptest -N -B tenant_acme -e "
SELECT 'tables', COUNT(*) FROM information_schema.tables WHERE table_schema='tenant_acme';
SELECT 'company_id_cols_remaining', COUNT(*) FROM information_schema.columns
  WHERE table_schema='tenant_acme' AND column_name='company_id';
SELECT 'fks_to_companies', COUNT(*) FROM information_schema.key_column_usage
  WHERE table_schema='tenant_acme' AND referenced_table_name='companies';
SELECT 'total_fks', COUNT(*) FROM information_schema.key_column_usage
  WHERE table_schema='tenant_acme' AND referenced_table_name IS NOT NULL;
SELECT 'users_email_unique', COUNT(*) FROM information_schema.statistics
  WHERE table_schema='tenant_acme' AND table_name='users' AND index_name='users_email_unique';
SELECT 'seed_countries', COUNT(*) FROM countries;
SELECT 'seed_settings', COUNT(*) FROM settings;
SELECT 'seed_roles', COUNT(*) FROM roles;
SELECT 'seed_languages', COUNT(*) FROM languages;
SELECT 'demo_users_should_be_0', COUNT(*) FROM users;
SELECT 'demo_attendances_should_be_0', COUNT(*) FROM attendances;
" 2>&1 | grep -v "Using a password"

echo "=== SEEDED BRANCH (from baseline seed) ==="
docker exec $C mysql -uroot -ptest -N -B tenant_acme -e "
SELECT CONCAT('branch id=',id,' name=',name,' is_main=',is_main,
              ' address=',IFNULL(address,'NULL'),
              ' email=',IFNULL(email,'NULL')) FROM branches;
" 2>&1 | grep -v "Using a password"

echo "=== FK INTEGRITY (insert a user against seeded branch) ==="
docker exec $C mysql -uroot -ptest tenant_acme -e "
INSERT INTO users (id,name,email,password,branch_id,created_at,updated_at)
  VALUES (1,'Admin','admin@acme.test','x',1,NOW(),NOW());
SELECT CONCAT('inserted user id=',id,' email=',email) FROM users;
" 2>&1 | grep -v "Using a password"

echo "=== BAD FK MUST FAIL (nonexistent branch) ==="
docker exec $C mysql -uroot -ptest tenant_acme -e "
INSERT INTO users (id,name,email,password,branch_id,created_at,updated_at)
  VALUES (9,'Ghost','ghost@acme.test','x',999,NOW(),NOW());
" 2>&1 | grep -v "Using a password" | head -2

echo "=== DUPLICATE EMAIL MUST FAIL (proves unique index) ==="
docker exec $C mysql -uroot -ptest tenant_acme -e "
INSERT INTO users (id,name,email,password,branch_id,created_at,updated_at)
  VALUES (2,'Dup','admin@acme.test','x',1,NOW(),NOW());
" 2>&1 | grep -v "Using a password" | head -3

docker rm -f $C >/dev/null 2>&1
echo "=== container removed ==="
