-- Migration: Standardise 'etat' and 'statut' values in 'exemplaires'
-- Date: 2025-12-11
-- Purpose: Normalize data to canonical values and update ENUM definitions.
-- WARNING: Always test on a backup/dev database before running in production.

START TRANSACTION;

-- 1) Backup table
CREATE TABLE IF NOT EXISTS exemplaires_backup LIKE exemplaires;
INSERT INTO exemplaires_backup SELECT * FROM exemplaires;

-- 2) Normalize 'etat' values
UPDATE exemplaires
SET etat = 'abimé'
WHERE LOWER(TRIM(etat)) IN ('abime', 'abimé', 'mauvais');

UPDATE exemplaires
SET etat = 'bon'
WHERE LOWER(TRIM(etat)) IN ('acceptable', 'bon');

UPDATE exemplaires
SET etat = 'neuf'
WHERE LOWER(TRIM(etat)) IN ('neuf');

-- 3) Normalize 'statut' values
UPDATE exemplaires
SET statut = 'emprunté'
WHERE LOWER(TRIM(statut)) IN ('emprunte', 'emprunté', 'emprunte');

UPDATE exemplaires
SET statut = 'disponible'
WHERE LOWER(TRIM(statut)) IN ('disponible');

UPDATE exemplaires
SET statut = 'perdu'
WHERE LOWER(TRIM(statut)) IN ('perdu');

UPDATE exemplaires
SET statut = 'maintenance'
WHERE LOWER(TRIM(statut)) IN ('maintenance');

-- 4) Optional: add 'reserve' status to enum if not present
-- Check for variants of reserve
-- SELECT DISTINCT statut FROM exemplaires; -- Run before altering ENUM to check existing values

-- Alter table to ensure ENUM definitions include standardized values (also adds reserve)
ALTER TABLE exemplaires
    MODIFY COLUMN etat ENUM('neuf','bon','abimé') NOT NULL DEFAULT 'bon';

ALTER TABLE exemplaires
    MODIFY COLUMN statut ENUM('disponible','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';

COMMIT;

-- Notes:
-- If the migration fails due to unexpected values, restore from backup using:
-- ROLLBACK; -- or
-- DELETE FROM exemplaires; INSERT INTO exemplaires SELECT * FROM exemplaires_backup;

-- Also consider running SELECT DISTINCT etat, LOWER(TRIM(etat)) AS etat_norm FROM exemplaires; and 
-- SELECT DISTINCT statut, LOWER(TRIM(statut)) AS statut_norm FROM exemplaires; before executing the migration to verify replacements.
