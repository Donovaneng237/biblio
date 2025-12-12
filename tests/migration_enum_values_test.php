<?php
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();

// 1) Check enum column for 'reserve'
$sql = "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exemplaires' AND COLUMN_NAME = 'statut' LIMIT 1";
$type = $db->fetch($sql);
if (!$type) {
    echo "Erreur: Impossible d'observer le type de colonne pour 'exemplaires.statut'\n";
    exit(1);
}

$hasReserve = strpos($type['COLUMN_TYPE'], "'reserve'") !== false;
echo "Enum 'statut' includes 'reserve'?: " . ($hasReserve ? "YES" : "NO") . "\n";

// 2) Check there are no rows using deprecated 'emprunte' variant
$deprecatedCount = $db->fetch("SELECT COUNT(*) as count FROM exemplaires WHERE LOWER(TRIM(statut)) IN ('emprunte')");
echo "Rows with 'emprunte' variant: " . ($deprecatedCount['count'] ?? 0) . "\n";

if (!$hasReserve) {
    echo "ÉCHEC: 'reserve' absent de l'ENUM 'statut'. Envisagez d'exécuter la migration.\n";
    exit(2);
}

if (($deprecatedCount['count'] ?? 0) > 0) {
    echo "ÉCHEC: Il existe encore des valeurs 'emprunte'. Normalisez la table avant d'exécuter une migration pour les supprimer.\n";
    exit(3);
}

echo "OK: La migration semble appliquée et il n'y a pas de valeurs 'emprunte'.\n";
exit(0);

?>
