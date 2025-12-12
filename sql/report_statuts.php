<?php
/**
 * Script d'inventaire des statuts existants dans exemplaires
 * Usage: php report_statuts.php
 */

require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();

try {
    $rowsNorm = $db->fetchAll("SELECT LOWER(TRIM(statut)) AS statut_norm, COUNT(*) AS c FROM exemplaires GROUP BY statut_norm ORDER BY c DESC");
    echo "Distinct statuts (LOWER(TRIM(statut))) et counts:\n";
    foreach ($rowsNorm as $r) {
        printf("%s => %d\n", $r['statut_norm'] ?? 'NULL', $r['c']);
    }

    echo "\nDistinct raw statut values and counts: \n";
    $rowsRaw = $db->fetchAll("SELECT statut AS raw, COUNT(*) AS c FROM exemplaires GROUP BY raw ORDER BY c DESC");
    foreach ($rowsRaw as $r) {
        printf("%s => %d\n", $r['raw'] ?? 'NULL', $r['c']);
    }

        echo "\nDistinct etat (LOWER(TRIM(etat))) and counts: \n";
        $rowsEtat = $db->fetchAll("SELECT LOWER(TRIM(etat)) AS etat_norm, COUNT(*) AS c FROM exemplaires GROUP BY etat_norm ORDER BY c DESC");
        foreach ($rowsEtat as $r) {
            printf("%s => %d\n", $r['etat_norm'] ?? 'NULL', $r['c']);
        }

        echo "\nDistinct raw etat values and counts: \n";
        $rowsEtatRaw = $db->fetchAll("SELECT etat AS raw, COUNT(*) AS c FROM exemplaires GROUP BY raw ORDER BY c DESC");
        foreach ($rowsEtatRaw as $r) {
            printf("%s => %d\n", $r['raw'] ?? 'NULL', $r['c']);
        }
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
