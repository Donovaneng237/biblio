<?php
/**
 * Configuration de connexion à la base de données.
 *
 * Modifier les constantes ci-dessous pour votre environnement (XAMPP par exemple).
 * Par défaut : hôte = 127.0.0.1, utilisateur = root, mot de passe vide (XAMPP).
 * Nom de base de données par défaut : 'papyrus'. Vous pouvez changer ce nom
 * si vous préférez `bibliotheque` ou autre.
 *
 * Pour créer la base et les tables, importez `sql/schema.sql` via phpMyAdmin
 * ou en ligne de commande :
 *
 * PowerShell (XAMPP, root sans mot de passe) :
 *   mysql -u root < "c:\xampp\htdocs\papyrus\sql\schema.sql"
 *
 * Si votre utilisateur MySQL a un mot de passe :
 *   mysql -u utilisateur -p < "c:\xampp\htdocs\papyrus\sql\schema.sql"
 */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'papyrus');
define('DB_USER', 'root');
define('DB_PASS', ''); // Par défaut XAMPP: mot de passe vide pour root

/**
 * Retourne une instance PDO connecté à la base configurée.
 * En cas d'erreur, stoppe l'exécution en affichant le message (dév).
 */
function getPDO()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // En développement afficher l'erreur ; en production, logger et afficher un message générique
        die('Erreur de connexion à la base de données : ' . $e->getMessage());
    }
}
