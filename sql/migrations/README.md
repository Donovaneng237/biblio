# Migrations

This folder contains SQL migration scripts for the Papyrus application.

## 2025-12-11 - Standardize exemplaire `etat` and `statut`

`2025-12-11-standardize-exemplaire-enums.sql` standardizes the `etat` and `statut` columns in the `exemplaires` table to canonical values and updates the table `ENUM` definitions.

Steps to apply:

1) Backup your database. Example:
```bash
mysqldump -u root -p papyrus_iuc > papyrus_iuc_backup_2025_12_11.sql
```

2) Review the migration script, especially the SELECT DISTINCT checks to confirm your values.

3) Run the migration against the database (on a test environment first):
```bash
mysql -u root -p papyrus_iuc < 2025-12-11-standardize-exemplaire-enums.sql
```

4) Verify values:
```sql
SELECT DISTINCT etat FROM exemplaires;
SELECT DISTINCT statut FROM exemplaires;
```

Rollback:
- If needed, restore the DB from the backup created in step 1, or use the `exemplaires_backup` table created by the migration:
```sql
DELETE FROM exemplaires;
INSERT INTO exemplaires SELECT * FROM exemplaires_backup;
```

Notes:
- This migration adds the `reserve` value to `statut` enum. If you don't want to include it, modify the migration accordingly.
- Always test migration on a staging environment before deploying to production.

## 2025-12-12 - Ensure 'reserve' exists and remove deprecated variants

`2025-12-12-ensure-reserve-and-remove-deprecated-statut-values.sql` ensures `reserve` is present in `statut` and removes deprecated values like 'emprunte' after normalizing any rows that used them.

Steps to apply (safe):
1) Run the script in dry-run mode (`--apply` is implemented in the helper) or review by running the SQL file directly:
```bash
mysql -u root -p papyrus_iuc < 2025-12-12-ensure-reserve-and-remove-deprecated-statut-values.sql
```
2) Confirm the results using the test script:
```bash
php ../tests/migration_enum_values_test.php
```
Rollback: same as above using the backup table (exemplaires_backup_2025_12_12).

