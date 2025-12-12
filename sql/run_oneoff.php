<?php
require_once __DIR__ . '/../config/database.php';

$db = Database::getInstance();

try {
    echo "Drop/create/insert backup...\n";
    $db->query('DROP TABLE IF EXISTS exemplaires_backup;');
    $db->query('CREATE TABLE exemplaires_backup LIKE exemplaires;');
    $db->query('INSERT INTO exemplaires_backup SELECT * FROM exemplaires;');
    echo "Backup table done.\n";

    echo "Update emprunte -> emprunté...\n";
    $db->query("UPDATE exemplaires SET statut = 'emprunté' WHERE LOWER(TRIM(statut)) IN ('emprunte');");
    echo "Update done.\n";

    echo "Check remaining variants...\n";
    $stmt = $db->fetch("SELECT COUNT(*) as count FROM exemplaires WHERE LOWER(TRIM(statut)) COLLATE utf8mb4_bin IN ('emprunte')");
    $remaining = $stmt['count'] ?? 0;
    echo "Remaining: $remaining\n";

    echo "Apply ALTER staments...\n";
    $db->query("ALTER TABLE exemplaires MODIFY COLUMN etat ENUM('neuf','bon','abimé') NOT NULL DEFAULT 'bon';");
    $db->query("ALTER TABLE exemplaires MODIFY COLUMN statut ENUM('disponible','emprunté','reserve','perdu','maintenance') NOT NULL DEFAULT 'disponible';");
    echo "ALTERs done.\n";

} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
