-- Migration: Add soft-delete support to exemplaires (deleted_at DATETIME)
-- Date: 2025-12-13
-- Purpose: Add `deleted_at` column to `exemplaires` to enable soft delete pattern.
-- WARNING: Test on staging first.

START TRANSACTION;

-- 0) Preview current structure
SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exemplaires';

-- 1) Backup
CREATE TABLE IF NOT EXISTS exemplaires_backup_2025_12_13 LIKE exemplaires;
INSERT INTO exemplaires_backup_2025_12_13 SELECT * FROM exemplaires;

-- 2) Add column if not exists
ALTER TABLE exemplaires
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL DEFAULT NULL;

COMMIT;

-- Rollback:
-- DELETE FROM exemplaires; INSERT INTO exemplaires SELECT * FROM exemplaires_backup_2025_12_13;
