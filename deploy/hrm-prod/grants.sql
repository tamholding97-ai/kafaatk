-- Central database + application user for the multi-tenant stack.
--
-- Run as root on tawseel_mysql. This server is SHARED with Tawseel production,
-- so every grant is pattern-scoped and none is `*.*` except the one that has
-- to be (SHOW_ROUTINE).
--
-- Gap this closes: TenantProvisioner::createDatabase() issues
-- `CREATE DATABASE IF NOT EXISTS tenant_<id>`, and the existing `hrm_prod`
-- user is granted only on `hrm_prod`. Without this, tenancy cannot provision
-- anything.

CREATE DATABASE IF NOT EXISTS `kafaat_central`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- MySQL 8.4 disables mysql_native_password, so this will be
-- caching_sha2_password. The app image ships mariadb-client, whose libmariadb3
-- supports it - but prove that (see verify.sh) rather than assume, because
-- "backups silently produced nothing" has precedent on this stack.
CREATE USER IF NOT EXISTS 'kafaat'@'%' IDENTIFIED BY '<KAFAAT_DB_PASSWORD>';

GRANT ALL PRIVILEGES ON `kafaat_central`.* TO 'kafaat'@'%';

-- A database-level grant on a LIKE pattern also authorises CREATE DATABASE for
-- names matching it, which is exactly what TenantProvisioner needs. The
-- backslash escapes the underscore so this matches `tenant_acme` but not
-- `tenantXacme`.
GRANT ALL PRIVILEGES ON `tenant\_%`.*   TO 'kafaat'@'%';

-- tenants:restore-drill creates and drops `drilltmp_<...>` scratch databases.
GRANT ALL PRIVILEGES ON `drilltmp\_%`.* TO 'kafaat'@'%';

-- TenantsBackup shells out to `mysqldump --routines`, which has required
-- SHOW_ROUTINE since MySQL 8.0.20. Without it every backup fails.
GRANT SHOW_ROUTINE ON *.* TO 'kafaat'@'%';

FLUSH PRIVILEGES;

-- DELIBERATELY NOT GRANTED: anything on `hrm_prod`.
--
-- The migration reads the old database from a root session. The tenancy
-- application must be structurally incapable of writing to it - that is half
-- the rollback guarantee, because it is what makes "point the old stack back
-- at hrm_prod" a complete recovery with no database restore.
