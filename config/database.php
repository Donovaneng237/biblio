<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Classe Database - Pattern Singleton pour connexion PDO
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;

    // Configuration de la base de données
    private const DB_HOST = 'localhost';
    private const DB_NAME = 'papyrus_iuc';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    // Options PDO pour sécurité et performance
    private const PDO_OPTIONS = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];

    /**
     * Constructeur privé pour empêcher l'instanciation directe
     */
    private function __construct()
    {
        $this->connect();
    }

    /**
     * Empêche le clonage de l'instance
     */
    private function __clone() {}

    /**
     * Empêche la désérialisation de l'instance
     */
    public function __wakeup()
    {
        throw new Exception("Cannot unserialize singleton");
    }

    /**
     * Obtient l'instance unique de la classe Database
     *
     * @return Database L'instance unique
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Établit la connexion à la base de données
     *
     * @throws Exception En cas d'erreur de connexion
     */
    private function connect(): void
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::DB_HOST,
                self::DB_NAME,
                self::DB_CHARSET
            );

            $this->connection = new PDO($dsn, self::DB_USER, self::DB_PASS, self::PDO_OPTIONS);

            // Test de la connexion
            $this->connection->query('SELECT 1');

        } catch (PDOException $e) {
            // Log de l'erreur (en production, utiliser un système de log approprié)
            error_log("Database Connection Error: " . $e->getMessage());

            // Message d'erreur générique pour l'utilisateur
            throw new Exception("Erreur de connexion à la base de données. Veuillez contacter l'administrateur.");
        }
    }

    /**
     * Retourne la connexion PDO
     *
     * @return PDO La connexion à la base de données
     */
    public function getConnection(): PDO
    {
        // Vérifier si la connexion est toujours active
        if ($this->connection === null) {
            $this->connect();
        }

        return $this->connection;
    }

    /**
     * Exécute une requête préparée avec paramètres
     *
     * @param string $sql La requête SQL
     * @param array $params Les paramètres de la requête
     * @return PDOStatement Le résultat de la requête
     * @throws Exception En cas d'erreur d'exécution
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw new Exception("Erreur lors de l'exécution de la requête.");
        }
    }

    /**
     * Récupère une seule ligne de résultat
     *
     * @param string $sql La requête SQL
     * @param array $params Les paramètres de la requête
     * @return array|false Le résultat ou false si aucun résultat
     */
    public function fetch(string $sql, array $params = [])
    {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Récupère toutes les lignes de résultat
     *
     * @param string $sql La requête SQL
     * @param array $params Les paramètres de la requête
     * @return array Tableau des résultats
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Insère des données et retourne l'ID du dernier insert
     *
     * @param string $sql La requête SQL d'insertion
     * @param array $params Les paramètres de la requête
     * @return string L'ID du dernier insert
     */
    public function insert(string $sql, array $params = []): string
    {
        $this->query($sql, $params);
        return $this->getConnection()->lastInsertId();
    }

    /**
     * Met à jour des données et retourne le nombre de lignes affectées
     *
     * @param string $sql La requête SQL de mise à jour
     * @param array $params Les paramètres de la requête
     * @return int Nombre de lignes affectées
     */
    public function update(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Supprime des données et retourne le nombre de lignes affectées
     *
     * @param string $sql La requête SQL de suppression
     * @param array $params Les paramètres de la requête
     * @return int Nombre de lignes affectées
     */
    public function delete(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Démarre une transaction
     */
    public function beginTransaction(): void
    {
        $this->getConnection()->beginTransaction();
    }

    /**
     * Valide une transaction
     */
    public function commit(): void
    {
        $this->getConnection()->commit();
    }

    /**
     * Annule une transaction
     */
    public function rollback(): void
    {
        $this->getConnection()->rollback();
    }

    /**
     * Vérifie si une transaction est active
     *
     * @return bool True si une transaction est active
     */
    public function inTransaction(): bool
    {
        return $this->getConnection()->inTransaction();
    }

    /**
     * Échappe une chaîne pour utilisation dans une requête SQL
     * Note: L'utilisation de requêtes préparées est recommandée
     *
     * @param string $value La valeur à échapper
     * @return string La valeur échappée
     */
    public function quote(string $value): string
    {
        return $this->getConnection()->quote($value);
    }

    /**
     * Retourne des informations sur la connexion à des fins de débogage
     *
     * @return array Informations sur la base de données
     */
    public function getConnectionInfo(): array
    {
        $pdo = $this->getConnection();
        return [
            'driver' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
            'version' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
            'connection_status' => $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS),
            'database' => self::DB_NAME,
            'charset' => self::DB_CHARSET
        ];
    }

    /**
     * Teste la connexion à la base de données
     *
     * @return bool True si la connexion est fonctionnelle
     */
    public function testConnection(): bool
    {
        try {
            $result = $this->fetch("SELECT 1 as test, NOW() as current_time");
            return $result && $result['test'] === 1;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Ferme explicitement la connexion
     */
    public function closeConnection(): void
    {
        $this->connection = null;
    }

    /**
     * Destructeur - ferme la connexion proprement
     */
    public function __destruct()
    {
        $this->closeConnection();
    }
}

/**
 * Fonction helper pour obtenir rapidement l'instance de base de données
 *
 * @return Database L'instance unique de la base de données
 */
function db(): Database
{
    return Database::getInstance();
}

/**
 * Configuration d'environnement et vérifications
 */
if (!extension_loaded('pdo') || !extension_loaded('pdo_mysql')) {
    throw new Exception("Extensions PDO et PDO_MySQL requises pour le fonctionnement de l'application.");
}

// Configuration PHP recommandée pour l'application
ini_set('display_errors', 0); // Masquer les erreurs en production
ini_set('log_errors', 1);     // Activer le logging des erreurs
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Définition des constantes globales de l'application
define('DB_CONNECTED', true);
define('PAPYRUS_VERSION', '1.0.0');
define('PAPYRUS_DB_VERSION', '1.0.0');

?>
