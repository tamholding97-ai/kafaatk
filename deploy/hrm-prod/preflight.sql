-- READ-ONLY pre-flight against the live single-tenant database.
--
-- Run days before the maintenance window. Every one of these must come back
-- clean, and the first one usually does not - which is why it is not a
-- window-day task.

-- 1. DUPLICATE / EMPTY EMAILS  ** hard blocker **
--
-- tenant-baseline.sql adds `users_email_unique`, and that index does NOT
-- include deleted_at - so a SOFT-DELETED duplicate still violates it. Fix
-- these in hrm_prod, with the customer, before the window: choosing which of
-- two employees' accounts wins is a human decision, not a migration step.
SELECT email, COUNT(*) AS n,
       SUM(deleted_at IS NULL) AS live_rows,
       GROUP_CONCAT(id ORDER BY id) AS ids
FROM hrm_prod.users
GROUP BY email
HAVING n > 1;

SELECT id, name, employee_id FROM hrm_prod.users
WHERE email IS NULL OR email = '';

-- 2. IS THIS ACTUALLY ONE TENANT?
--
-- More than one row here means the premise of the whole migration is wrong:
-- stop and re-plan rather than folding two companies into one tenant.
SELECT id, name, company_name, subdomain, is_subscription, status, deleted_at
FROM hrm_prod.companies;

-- 3. MAIN BRANCH MUST EXIST
--
-- languages, weekends and leave_types carry NOT NULL foreign keys to
-- branches.id, and the vendor schema defaults users.branch_id to '1'.
SELECT id, name, is_main, deleted_at FROM hrm_prod.branches ORDER BY id;

-- 4. ORPHAN SWEEP
--
-- Generates one query per foreign key. Run the output, trim the trailing
-- UNION ALL, and expect every n = 0. Importing with FOREIGN_KEY_CHECKS=0 and
-- then re-enabling them will reject anything found here. (The Dockerfile
-- records repairing 2 rows orphaned against `designations`, so check them all,
-- not only that one.)
SELECT CONCAT(
         'SELECT ''', TABLE_NAME, '.', COLUMN_NAME, ''' AS fk, COUNT(*) AS n FROM `',
         TABLE_NAME, '` c LEFT JOIN `', REFERENCED_TABLE_NAME, '` p ON c.`',
         COLUMN_NAME, '` = p.`', REFERENCED_COLUMN_NAME, '` WHERE c.`',
         COLUMN_NAME, '` IS NOT NULL AND p.`', REFERENCED_COLUMN_NAME,
         '` IS NULL UNION ALL'
       ) AS q
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'hrm_prod' AND REFERENCED_TABLE_NAME IS NOT NULL;

-- 5. SIZE THE WINDOW
--
-- Step 11 of the runbook (dump + import) scales with these.
SELECT table_name, table_rows,
       ROUND((data_length + index_length) / 1048576, 1) AS mb
FROM information_schema.tables
WHERE table_schema = 'hrm_prod'
ORDER BY (data_length + index_length) DESC
LIMIT 20;
