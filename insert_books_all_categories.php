<?php
/**
 * Script pour insérer des livres dans toutes les catégories
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 */

// Inclure le fichier de configuration de la base de données
require_once __DIR__ . '/config/database.php';

try {
    // Obtenir l'instance de la base de données
    $db = Database::getInstance();
    
    // Vérifier la connexion avec une requête plus simple
    try {
        $result = $db->fetch("SELECT 1 as test");
        if (!$result || $result['test'] !== 1) {
            throw new Exception("La requête de test a échoué");
        }
        echo "Connexion à la base de données réussie.\n";
    } catch (Exception $e) {
        throw new Exception("Impossible de se connecter à la base de données: " . $e->getMessage());
    }
    
    // Récupérer toutes les catégories
    $categories = $db->fetchAll("SELECT id, nom FROM categories ORDER BY id");
    
    echo "Catégories trouvées: " . count($categories) . "\n";
    foreach ($categories as $category) {
        echo "- ID: " . $category['id'] . " | Nom: " . $category['nom'] . "\n";
    }
    
    // Définir des livres pour chaque catégorie existante
    $booksToAdd = [];
    
    // Créer des livres pour chaque catégorie
    foreach ($categories as $category) {
        $categoryId = $category['id'];
        $categoryName = $category['nom'];
        
        // Générer des livres spécifiques à chaque catégorie
        switch ($categoryId) {
            case 10: // Scientifique
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Encyclopédie des Sciences',
                        'auteur' => 'Collectif',
                        'isbn' => '978-2-10-059440-6',
                        'description' => 'Référence complète sur les sciences',
                        'image_couverture' => 'sciences-encyclopedie.jpg'
                    ]
                ];
                break;
                
            case 11: // Littéraire
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Anthologie de la Littérature Française',
                        'auteur' => 'Collectif',
                        'isbn' => '978-2-10-059441-3',
                        'description' => 'Recueil des grands classiques littéraires',
                        'image_couverture' => 'litterature-anthologie.jpg'
                    ]
                ];
                break;
                
            case 12: // Informatique
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Python pour les Débutants',
                        'auteur' => 'John Smith',
                        'isbn' => '978-2-10-059436-9',
                        'description' => 'Guide complet pour apprendre Python de zéro',
                        'image_couverture' => 'python-debutants.jpg'
                    ],
                    [
                        'titre' => 'Intelligence Artificielle: Concepts et Applications',
                        'auteur' => 'Marie Dubois',
                        'isbn' => '978-2-10-059437-6',
                        'description' => 'Introduction aux concepts fondamentaux de l\'IA',
                        'image_couverture' => 'ia-concepts.jpg'
                    ]
                ];
                break;
                
            case 13: // Mathématique
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Probabilités et Processus Stochastiques',
                        'auteur' => 'Yves Caumel',
                        'isbn' => '978-2-10-054322-0',
                        'description' => 'Cours et exercices corrigés en probabilités',
                        'image_couverture' => 'probabilites-stochastiques.jpg'
                    ]
                ];
                break;
                
            case 14: // Technologie
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'L\'Internet des Objets',
                        'auteur' => 'Thomas Martin',
                        'isbn' => '978-2-10-059442-0',
                        'description' => 'Comprendre et maîtriser l\'IoT',
                        'image_couverture' => 'internet-objets.jpg'
                    ]
                ];
                break;
                
            case 15: // Art et Loisirs
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Peindre à l\'Huile pour les Débutants',
                        'auteur' => 'Sophie Laurent',
                        'isbn' => '978-2-10-059443-7',
                        'description' => 'Techniques de base pour la peinture à l\'huile',
                        'image_couverture' => 'peinture-huile.jpg'
                    ]
                ];
                break;
                
            case 16: // Mémoire Master
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Impact des Nouvelles Technologies sur l\'Éducation',
                        'auteur' => 'Étudiant Master',
                        'isbn' => null,
                        'description' => 'Mémoire de master sur l\'impact technologique',
                        'fichier_pdf' => 'memoires/2024/memoire_technologies_education.pdf',
                        'image_couverture' => 'default-book.jpg' // Valeur par défaut pour les fichiers PDF
                    ]
                ];
                break;
                
            case 17: // Rapport de stage BTS/LICENCE
                $booksToAdd[$categoryId] = [
                    [
                        'titre' => 'Analyse de la Satisfaction Client',
                        'auteur' => 'Étudiant IUC',
                        'isbn' => null,
                        'description' => 'Rapport de stage sur l\'analyse de satisfaction client',
                        'fichier_pdf' => 'rapports/2024/rapport_satisfaction_client.pdf',
                        'image_couverture' => 'default-book.jpg' // Valeur par défaut pour les fichiers PDF
                    ]
                ];
                break;
        }
    }
    
    $addedBooks = 0;
    
    // Insérer les livres
    foreach ($categories as $category) {
        $categoryId = $category['id'];
        $categoryName = $category['nom'];
        
        echo "\nTraitement de la catégorie: $categoryName (ID: $categoryId)\n";
        
        if (isset($booksToAdd[$categoryId])) {
            foreach ($booksToAdd[$categoryId] as $bookData) {
                // Préparer les données du livre
                $sql = "INSERT INTO livres (titre, auteur, category_id, isbn, description, image_couverture" . 
                      (isset($bookData['fichier_pdf']) ? ", fichier_pdf" : "") . ") VALUES (?, ?, ?, ?, ?, ?" . 
                      (isset($bookData['fichier_pdf']) ? ", ?" : "") . ")";
                
                $params = [
                    $bookData['titre'],
                    $bookData['auteur'],
                    $categoryId,
                    $bookData['isbn'],
                    $bookData['description'],
                    $bookData['image_couverture'] // Toujours défini maintenant
                ];
                
                if (isset($bookData['fichier_pdf'])) {
                    $params[] = $bookData['fichier_pdf'];
                }
                
                // Insérer le livre
                $bookId = $db->insert($sql, $params);
                echo "  - Livre ajouté: {$bookData['titre']} (ID: $bookId)\n";
                $addedBooks++;
                
                // Pour les livres physiques (catégories 10-15), ajouter des exemplaires
                if ($categoryId >= 10 && $categoryId <= 15) {
                    // Ajouter 2 exemplaires pour chaque livre
                    for ($i = 1; $i <= 2; $i++) {
                        $codeBarre = "IUC" . str_pad($bookId, 3, '0', STR_PAD_LEFT) . str_pad($i, 3, '0', STR_PAD_LEFT);
                        $etat = ($i == 1) ? 'neuf' : 'bon';
                        
                        $exemplaireSql = "INSERT INTO exemplaires (livre_id, code_barre, etat, statut) VALUES (?, ?, ?, 'disponible')";
                        $db->insert($exemplaireSql, [$bookId, $codeBarre, $etat]);
                        echo "    * Exemplaire ajouté: $codeBarre (État: $etat)\n";
                    }
                }
            }
        } else {
            echo "  - Aucun livre à ajouter pour cette catégorie\n";
        }
    }
    
    echo "\n=== RÉSUMÉ ===\n";
    echo "Nombre total de livres ajoutés: $addedBooks\n";
    echo "Les livres ont été insérés dans toutes les catégories avec succès!\n";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
?>