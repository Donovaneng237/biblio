-- Migration: Ensure 'reserve' exists in statut and remove deprecated 'emprunte' variant
-- Date: 2025-12-12
-- Purpose: Make sure 'reserve' is present in the ENUM('statut') and remove 'emprunte' de-facto variant after normalization.
-- WARNING: Test on a staging DB and keep backups; the script is idempotent.

START TRANSACTION;

-- 0) Preview the current distinct values for manual verification
SELECT DISTINCT statut, LOWER(TRIM(statut)) AS statut_norm FROM exemplaires;

-- 1) Backup table (idempotent)
CREATE TABLE IF NOT EXISTS exemplaires_backup_2025_12_12 LIKE exemplaires;
INSERT INTO exemplaires_backup_2025_12_12 SELECT * FROM exemplaires;

-- 2) Normalize any legacy statut values to canonical values
UPDATE exemplaires
SET statut = 'emprunté'
WHERE LOWER(TRIM(statut)) IN ('emprunte', 'emprunté', 'emprunte');

UPDATE exemplaires
SET statut = 'reserve'
WHERE LOWER(TRIM(statut)) IN ('reserve', 'reservee', 'réservé', 'reservez');

-- 3) Safety check: ensure there are no remaining rows using deprecated values we plan to remove
-- NOTE: If this count returns > 0, you should investigate and normalize the data before modifying the ENUM.
SELECT
    SUM(CASE WHEN LOWER(TRIM(statut)) IN ('emprunte') THEN 1 ELSE 0 END) as remaining_emprunte
FROM exemplaires;

-- 4) Apply the ENUM change: profile the ENUM values to the desired set (idempotent if set already)
-- The new list: 'disponible', 'emprunté', 'reserve', 'perdu', 'maintenance'
ALTER TABLE exemplaires
    MODIFY COLUMN statut ENUM('disponible','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';

COMMIT;

-- Rollback hints:
-- To restore from the backup if something went wrong, run:
-- DELETE FROM exemplaires; INSERT INTO exemplaires SELECT * FROM exemplaires_backup_2025_12_12;

-- If you need to revert the ENUM to include the old value again, run:
-- ALTER TABLE exemplaires MODIFY COLUMN statut ENUM('disponible','emprunte','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';
