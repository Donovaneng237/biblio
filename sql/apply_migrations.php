<?php
/**
 * Apply migrations by running the normalization helper and SQL migration files
 * Usage: php apply_migrations.php --apply
 * Warning: This executes SQL statements on the configured database.
 */

require_once __DIR__ . '/../config/database.php';

$apply = in_array('--apply', $argv);
if (!$apply) {
    echo "This will apply migrations to the database. Use --apply to confirm.\n";
    exit(1);
}

$db = Database::getInstance();

$migrationsDir = __DIR__ . '/migrations';
$migrations = glob($migrationsDir . '/*.sql');
sort($migrations); // ensure they run in order

echo "Running normalization helper (apply)\n";
$cmd = escapeshellcmd('C:/xampp/php/php.exe') . ' ' . escapeshellarg(__DIR__ . '/normalize_exemplaires.php') . ' --add-statut=reserve --remove-statut=emprunte --apply';
passthru($cmd, $return);
if ($return !== 0) {
    echo "Normalization helper failed (exit code: $return). Aborting.\n";
    exit(2);
}

echo "Applying SQL migrations via PDO...\n";

// Ensure migration backup table does not already exist to avoid duplicate insert failures
try {
    $db->query('DROP TABLE IF EXISTS exemplaires_backup;');
    echo "Dropped any existing exemplaires_backup table to avoid conflicts.\n";
} catch (Exception $e) {
    echo "Warning: Unable to drop existing exemplaires_backup table: " . $e->getMessage() . "\n";
}

try {
    foreach ($migrations as $file) {
        echo "Applying: " . basename($file) . "\n";
        $sql = file_get_contents($file);
        if ($sql === false) {
            echo "Failed to read: $file\n";
            exit(3);
        }

        // Split SQL into statements & handle windows CRLF endings and trailing semicolons
        $lines = preg_split('/;\s*(\r\n|\n|$)/', $sql);
        try {
            foreach ($lines as $stmt) {
                $trim = trim($stmt);
                if ($trim === '') continue;
                // Remove leading comment lines (starting with --) if any, to reveal SQL following them
                $stmtLines = preg_split('/\r\n|\n|\r/', $trim);
                $sqlParts = [];
                foreach ($stmtLines as $l) {
                    if (preg_match('/^\s*--/', $l)) continue;
                    $sqlParts[] = $l;
                }
                $toExec = trim(implode("\n", $sqlParts));
                if ($toExec === '') continue; // nothing to execute after stripping comments
                echo "EXECUTING: " . substr($toExec, 0, 200) . "...\n";
                $db->query($toExec);
            }
        } catch (Exception $e) {
            echo "Error applying migration file " . basename($file) . ": " . $e->getMessage() . "\n";
            exit(4);
        }
    }
    echo "All migrations applied successfully.\n";
} catch (Exception $e) {
    echo "Migration error: " . $e->getMessage() . "\n";
    exit(5);
}

// Run verification report
echo "\nVerification: distinct statuses and counts\n";
$rows = $db->fetchAll("SELECT LOWER(TRIM(statut)) AS statut_norm, COUNT(*) AS c FROM exemplaires GROUP BY statut_norm ORDER BY c DESC");
foreach ($rows as $r) {
    printf("%s => %d\n", $r['statut_norm'] ?? 'NULL', $r['c']);
}

exit(0);
