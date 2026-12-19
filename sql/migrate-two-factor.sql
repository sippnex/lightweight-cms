-- Add the columns for two-factor authentication on existing installs (safe to run more than once).
-- Without them, logins keep working, but two-factor authentication cannot be turned on.
SET @missing = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'totp_secret');
SET @sql = IF(@missing,
  'ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) NULL AFTER name, ADD COLUMN totp_last_step BIGINT UNSIGNED NULL AFTER totp_secret, ADD COLUMN recovery_codes TEXT NULL AFTER totp_last_step',
  'DO 0');
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;
