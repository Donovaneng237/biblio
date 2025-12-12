<?php
require_once 'config/database.php';

try {
    $db = Database::getInstance();
    $count = $db->fetch('SELECT COUNT(*) as total FROM livres');
    echo "Total livres: " . $count['total'] . "\n";
    
    // Also show the last few books added
    $recentBooks = $db->fetchAll('SELECT l.id, l.titre, l.auteur, c.nom as categorie FROM livres l JOIN categories c ON l.category_id = c.id ORDER BY l.id DESC LIMIT 10');
    echo "\nDerniers livres ajoutés:\n";
    foreach ($recentBooks as $book) {
        echo "- {$book['titre']} par {$book['auteur']} ({$book['categorie']}) [ID: {$book['id']}]\n";
    }
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
?>