-- Run once in phpMyAdmin after selecting the work_management database.
-- This upgrades either the original schema or the earlier link-verification schema.
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS email_verification_code_hash VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS email_verification_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS email_verification_expires_at DATETIME NULL DEFAULT NULL;

