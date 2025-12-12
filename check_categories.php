<?php
require_once 'config/database.php';

try {
    $db = Database::getInstance();
    $categories = $db->fetchAll('SELECT id, nom FROM categories ORDER BY id');
    
    echo "Catégories existantes :\n";
    foreach ($categories as $cat) {
        echo $cat['id'] . ' => ' . $cat['nom'] . "\n";
    }
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
?>