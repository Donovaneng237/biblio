# Migration PR: Add/Standardize enum values for `exemplaires.statut` and helpers

## Summary
- This PR standardizes `etat`/`statut` values and updates the schema & helpers for enum values. It includes a new migration to add `reserve` and normalize/remove deprecated variants.

## Changes
- SQL migrations: `sql/migrations/2025-12-11-standardize-exemplaire-enums.sql`, `sql/migrations/2025-12-12-ensure-reserve-and-remove-deprecated-statut-values.sql`
- Helper: `sql/normalize_exemplaires.php` (flags for `--add-statut` / `--remove-statut` and checks)
- PowerShell automation: `sql/auto_migrate.ps1`
- Tests: `tests/migration_enum_values_test.php`, `tests/status_normalization_test.php`
- Other: Updated `sql/papyrus_database.sql` to include `reserve`

## Deployment Checklist
Follow `sql/migrations/PR_DEPLOYMENT_CHECKLIST.md`.

## Rollback Procedure
Follow steps in `PR_DEPLOYMENT_CHECKLIST.md` under `Rollback`.

## QA / Testing
- Please run all tests in `tests/` to validate normalization and enum presence. If possible, deploy to a staging environment first and run full QA and user tests.

## Risk
- ALTER ENUM changes can fail if data values still reference the removed variant. The helper script ensures normalization, but please ensure staging checks.

---
Please review the migration scripts and helper scripts, and run the dry-run on staging before merging.
