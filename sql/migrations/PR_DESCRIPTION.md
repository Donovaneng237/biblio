# PR Description: Add `reserve` statu and normalize `statut`/`etat` values

This PR provides a database migration and helper scripts to standardize enumerated values for the `exemplaires` table (`etat` and `statut`). It addresses inconsistent or accented legacy values that block `ALTER TABLE` actions on ENUM columns. The PR includes updates to the model mapping and tests as needed.

## Files changed
- `sql/migrations/2025-12-11-standardize-exemplaire-enums.sql`
- `sql/migrations/2025-12-12-ensure-reserve-and-remove-deprecated-statut-values.sql`
- `sql/normalize_exemplaires.php` (helper, now with CLI flags)
- `sql/auto_migrate.ps1` (PowerShell helper for staged migration)
- `sql/papyrus_database.sql` updated to include `reserve` value
- `tests/migration_enum_values_test.php` added to check the DB state
- `tests/status_normalization_test.php` kept for unit normalization tests
- `models/Book.php` (soft-delete/restore + status normalization)
- `models/Loan.php` (loan validation rejects soft-deleted exemplaires)
- `tests/soft_delete_exemplaires_test.php`
- `tests/loan_rejects_soft_deleted_test.php`
- `.github/workflows/migration_tests.yml` new workflow to run tests in CI
- `.github/PULL_REQUEST_TEMPLATE.md` PR template updated

## Motivation
- ENUMs are sensitive to existing values; if we want to remove old/invalid values, we must first normalize actual rows and only then change the column definition. Additionally, the UI assumes `reserve` exists in `statut` and must be handled correctly.

## Summary of the Approach
1. Normalize values in the DB (scriptable via `normalize_exemplaires.php`).
2. Ensure `reserve` is present in the table's ENUM (for new installs and after migration).
3. Remove old variants (e.g., `emprunte`) only after data is normalized.

## Tests & Validation
- `tests/status_normalization_test.php` ensures model functions normalize input correctly.
- `tests/migration_enum_values_test.php` ensures the enum includes `reserve` and that there are no rows using `emprunte`.
- `tests/soft_delete_exemplaires_test.php` validates the soft-delete lifecycle (delete, includeDeleted list, restore).
- `tests/loan_rejects_soft_deleted_test.php` validates loan creation is rejected when the exemplaire is soft-deleted and accepted post-restore.
- Integration smoke tests verify loan flows and admin restore behavior.

## Operational Notes
- This migration can be executed by `sql/auto_migrate.ps1` or manually using the CLI helper + SQL files.
- Always perform on staging before production.
 - Use `sql/report_loans.php` after applying the migration to verify no existing active loans reference soft-deleted exemplaires.
 - Follow `sql/migrations/PR_DEPLOYMENT_CHECKLIST.md` for detailed pre-deploy and rollback steps.
