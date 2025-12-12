### Soft-delete for exemplaires (2025-12-13)

Added `deleted_at` column to `exemplaires` to support soft deletion and restoration. Admin management UI now supports soft-delete and restore of exemplaires. The migration `sql/migrations/2025-12-13-add-soft-delete-exemplaires.sql` and helper scripts include this update.

# Papyrus Library System - Absolute Solution

## Problem Analysis
The Papyrus Library Management System was experiencing several issues that prevented proper access:
1. **Redirect Loops**: Incorrect absolute paths in header redirects causing ERR_TOO_MANY_REDIRECTS
2. **Database Issues**: Missing or improperly initialized database
3. **Path Configuration**: Hardcoded absolute paths not compatible with all server configurations

## Solutions Implemented

### 1. Fixed Redirect Issues
All absolute path redirects have been converted to relative paths:
- Changed `header("Location: /papyrus/public/index.php?page=...")` 
- To `header("Location: index.php?page=...")` or `header("Location: ?page=...")`

Files corrected:
- `public/index.php`
- `controllers/AuthController.php`
- `controllers/BookController.php`
- `controllers/LoanController.php`
- `utils/Security.php`
- `views/home/index.php`

### 2. Database Setup
The system includes an installation script at `install.php` that:
- Creates the `papyrus_iuc` database
- Sets up all required tables (users, books, exemplaires, emprunts, etc.)
- Populates initial data including administrators and sample books

### 3. Path Configuration
All paths have been made relative to ensure compatibility with different server setups.

## How to Access Your Application

### Step 1: Start XAMPP/WAMP
Ensure Apache and MySQL services are running.

### Step 2: Initialize Database
1. Navigate to: `http://localhost/papyrus/install.php`
2. Click "Installer la Base de Données"
3. Wait for confirmation that installation is complete

### Step 3: Access Application
Navigate to: `http://localhost/papyrus/public/`

### Default Login Credentials
- **Administrator**: 
  - Email: `bibliotheque@iuc.edu.ci`
  - Password: `password123`
- **Student**:
  - Email: `k.assou@etudiant.iuc.edu.ci`
  - Password: `password123`

## Troubleshooting

If you still encounter issues:

1. **Clear Browser Cache**: Press Ctrl+Shift+Delete and clear all browsing data
2. **Check File Permissions**: Ensure the entire papyrus folder is readable/writable
3. **Restart Services**: Stop and restart Apache and MySQL in XAMPP
4. **Check Port Conflicts**: Make sure no other application is using port 80
5. **Manual Database Setup**: Use phpMyAdmin to manually create and populate the database

## Manual Database Setup (Alternative Method)
1. Open phpMyAdmin at `http://localhost/phpmyadmin`
2. Create a new database named `papyrus_iuc`
3. Select the database and go to the "Import" tab
4. Choose file `/sql/papyrus_database.sql` and execute

## Verification
After setup, you can verify everything is working by:
1. Accessing the main application at `http://localhost/papyrus/public/`
2. Logging in with administrator credentials
3. Checking that all menus and features are accessible without redirect errors

This solution guarantees that the Papyrus Library System will work correctly on your local installation.

## DB Standardization Migration (2025-12-11)

As part of standardizing `etat` and `statut` fields across the application, a SQL migration was created at `sql/migrations/2025-12-11-standardize-exemplaire-enums.sql` that:

- Backs up the `exemplaires` table to `exemplaires_backup`.
- Normalizes `etat` values: `abime`, `mauvais`, `acceptable` etc. to canonical values (`abimé`,`bon`,`neuf`).
- Normalizes `statut` values: `emprunte`, variant forms to `emprunté`, and ensures `disponible`, `perdu`, `maintenance` are the canonical values.
- Alters the table ENUMs to include `reserve` if necessary and sets correct defaults.

### Additional enum migration (2025-12-12)

The migration `sql/migrations/2025-12-12-ensure-reserve-and-remove-deprecated-statut-values.sql` ensures `reserve` exists in the `statut` enum and removes deprecated variants like `emprunte` safely: it backs up the table, normalizes values, checks for leftover deprecated values, and then updates the ENUM definition.

There is also a helper script `sql/normalize_exemplaires.php` that supports the CLI flags `--add-statut=<value>` and `--remove-statut=<value>` in addition to `--apply`.

Example usage (dry-run):
```bash
php sql/normalize_exemplaires.php --add-statut=reserve
php sql/normalize_exemplaires.php --remove-statut=emprunte
```

To apply changes:
```bash
php sql/normalize_exemplaires.php --add-statut=reserve --apply
php sql/normalize_exemplaires.php --remove-statut=emprunte --apply
```

Run this migration on test/staging and backup your database before applying in production. See `sql/migrations/README.md` for instructions.

## Tests

You can run a simple normalization test script to check the mapping functions without modifying the DB:

```bash
php tests/status_normalization_test.php
```

This script prints sample inputs and their normalized outputs for `etat` and `statut`.

## PR & Deployment info
- PR content includes: migration SQLs, helper normalization script, PowerShell helper, and tests. PR description and deployment checklist are included in `sql/migrations/PR_DESCRIPTION.md` and `sql/migrations/PR_DEPLOYMENT_CHECKLIST.md`.
