-- Add the columns for single sign-on (OpenID Connect) on existing installs (safe to run more than once).
-- Without them, logins with a password keep working, but single sign-on cannot be used.
SET @missing = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'oidc_subject');
SET @sql = IF(@missing,
  'ALTER TABLE users ADD COLUMN oidc_issuer VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL AFTER recovery_codes, ADD COLUMN oidc_subject VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL AFTER oidc_issuer, ADD UNIQUE KEY uniq_users_oidc (oidc_issuer, oidc_subject)',
  'DO 0');
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;
