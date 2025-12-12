<?php
/**
 * Script d'assistance de migration pour standardiser 'etat' et 'statut' de la table exemplaires
 * Usage: php normalize_exemplaires.php [--apply] [--add-statut=reserve] [--remove-statut=emprunte]
 *
 * Example: php normalize_exemplaires.php --add-statut=reserve --apply
 * Example: php normalize_exemplaires.php --remove-statut=emprunte --apply
 * Sans --apply: affichera les opérations prévues sans exécuter.
 */

require_once __DIR__ . '/../config/database.php';

$apply = in_array('--apply', $argv);

// CLI flags: --add-statut=<value> and --remove-statut=<value>
$addStatut = null;
$removeStatut = null;
foreach ($argv as $arg) {
    if (strpos($arg, '--add-statut=') === 0) {
        $addStatut = substr($arg, strlen('--add-statut='));
    }
    if (strpos($arg, '--remove-statut=') === 0) {
        $removeStatut = substr($arg, strlen('--remove-statut='));
    }
}

$db = Database::getInstance();

echo "Connexion DB OK.\n";

echo "Opérations prévues (dry run). Use --apply to execute.\n\n";

$sqls = [
    // Create a fresh backup table (drop if exists to avoid duplicate key errors on repeated runs)
    "DROP TABLE IF EXISTS exemplaires_backup;",
    "CREATE TABLE exemplaires_backup LIKE exemplaires;",
    "INSERT INTO exemplaires_backup SELECT * FROM exemplaires;",
    "UPDATE exemplaires SET etat = 'abimé' WHERE LOWER(TRIM(etat)) IN ('abime', 'abimé', 'mauvais');",
    "UPDATE exemplaires SET etat = 'bon' WHERE LOWER(TRIM(etat)) IN ('acceptable', 'bon');",
    "UPDATE exemplaires SET etat = 'neuf' WHERE LOWER(TRIM(etat)) = 'neuf';",
    "UPDATE exemplaires SET statut = 'emprunté' WHERE LOWER(TRIM(statut)) IN ('emprunte', 'emprunté', 'emprunte');",
    "UPDATE exemplaires SET statut = 'disponible' WHERE LOWER(TRIM(statut)) = 'disponible';",
    "UPDATE exemplaires SET statut = 'perdu' WHERE LOWER(TRIM(statut)) = 'perdu';",
    "UPDATE exemplaires SET statut = 'maintenance' WHERE LOWER(TRIM(statut)) = 'maintenance';",
    "ALTER TABLE exemplaires MODIFY COLUMN etat ENUM('neuf','bon','abimé') NOT NULL DEFAULT 'bon';",
    "ALTER TABLE exemplaires MODIFY COLUMN statut ENUM('disponible','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';",
];

// If user requested to add a statut (e.g. reserve), build and add a safe ALTER command.
if ($addStatut) {
    $statutClean = strtolower(trim($addStatut));
    // Normalize accents for our check
    $statutClean = str_replace(['é','è','ê'], 'e', $statutClean);
    // If the requested statut is already present -- skip. Otherwise, create a new ALTER statement that includes it.
    // Note: we include the canonical set that we will enforce here.
    $sqls[] = "ALTER TABLE exemplaires MODIFY COLUMN statut ENUM('disponible','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';";
}

// If user requested to remove a statut (e.g. 'emprunte'), ensure no rows use it, and provide an ALTER statement to remove it.
if ($removeStatut) {
    $statutRemoveClean = strtolower(trim($removeStatut));
    $statutRemoveClean = str_replace(['é','è','ê'], 'e', $statutRemoveClean);
    // We'll normalize values to canonical ones first to allow safe removal of the variant
    // Add normalization step for the variant (e.g., 'emprunte' -> 'emprunté')
    if ($statutRemoveClean === 'emprunte') {
        $sqls[] = "UPDATE exemplaires SET statut = 'emprunté' WHERE LOWER(TRIM(statut)) IN ('emprunte');";
    }
    if ($statutRemoveClean === 'reservee' || $statutRemoveClean === 'reservé' || $statutRemoveClean === 'reserve') {
        $sqls[] = "UPDATE exemplaires SET statut = 'reserve' WHERE LOWER(TRIM(statut)) IN ('reservee', 'réservé', 'reserve', 'reservez');";
    }
    // Now add the ALTER that excludes the removed variant - this example excludes 'emprunte'
    $sqls[] = "ALTER TABLE exemplaires MODIFY COLUMN statut ENUM('disponible','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';";
}

foreach ($sqls as $sql) {
    echo "-- $sql\n";
}

if ($apply) {
    try {
        // Step 1: Execute backup + DML statements which are safe to run outside a long transaction
        foreach ($sqls as $sql) {
            $trim = trim($sql);
            // Execute DML (DROP/CREATE/INSERT/UPDATE) first; skip ALTER for later
            if (stripos($trim, 'ALTER TABLE') === 0) {
                continue;
            }
            // We will run UPDATE statements within a short transaction for safety
            $db->query($sql);
        }

        // Step 2: soft update normalization within a transaction (group UPDATEs)
        try {
            $db->beginTransaction();
            foreach ($sqls as $sql) {
                $trim = trim($sql);
                if (stripos($trim, 'UPDATE') === 0) {
                    $db->query($sql);
                }
            }
            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                try { $db->rollback(); } catch (Exception $e2) { /* ignore */ }
            }
            echo "Erreur lors des UPDATEs: " . $e->getMessage() . "\n";
            exit(1);
        }

        // Step 3: if we are removing a statut variant, ensure there are no rows remaining with that variant before ALTER
        if ($removeStatut) {
            $checkVariant = strtolower(trim($removeStatut));
            $checkVariant = str_replace(['é','è','ê'], 'e', $checkVariant);
            // build variants to check
            $variants = [];
            if ($checkVariant === 'emprunte') {
                // Only check for the non-canonical variant we intend to remove
                $variants = ['emprunte'];
            } elseif ($checkVariant === 'reserve' || $checkVariant === 'reservee' || $checkVariant === 'réservé') {
                // For reserve, check for legacy variants only; canonical 'reserve' should be allowed
                $variants = ['reservee', 'réservé', 'reservez'];
            } else {
                $variants = [$checkVariant];
            }
            $inList = implode(', ', array_fill(0, count($variants), '?'));
            // Use a binary/diacritic-sensitive collation to avoid accent-insensitive matches (e.g. 'emprunté' matching 'emprunte')
            $sqlCheck = "SELECT COUNT(*) as count FROM exemplaires WHERE LOWER(TRIM(statut)) COLLATE utf8mb4_bin IN ($inList)";
            $stmt = $db->fetch($sqlCheck, $variants);
            $remaining = $stmt['count'] ?? 0;
            if ($remaining > 0) {
                if ($db->inTransaction()) {
                    $db->rollback();
                }
                echo "Interdit: Il reste des lignes utilisant le statut variant '{$removeStatut}'. Normalisez-les avant d'exécuter la suppression formelle.\n";
                exit(1);
            }
        }

        // Step 3: Execute non-update statements (ALTER / CREATE TABLE / INSERT etc.)
        // Step 4: execute ALTER statements now (outside transaction) to avoid implicit commit conflicts
        foreach ($sqls as $sql) {
            $trim = trim($sql);
            if (stripos($trim, 'ALTER TABLE') === 0) {
                $db->query($sql);
            }
        }
        echo "Migration appliquée avec succès.\n";
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        echo "Erreur: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    echo "\nDry run terminé. Aucune modification effectuée.\n";
}

?>
