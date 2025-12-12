<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Classe Session - Gestion sécurisée des sessions PHP
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

class Session
{
    private static bool $started = false;

    /**
     * Démarre une session sécurisée
     */
    public static function start(): void
    {
        if (self::$started) {
            return;
        }

        // If running from CLI, use a simple in-memory session and avoid headers/session functions
        if (PHP_SAPI === 'cli') {
            if (!self::$started) {
                if (!isset($_SESSION)) {
                    $_SESSION = [];
                }
                self::$started = true;
            }
            return;
        }

        // When running in web context, avoid setting session ini settings if headers already sent
        if (!headers_sent()) {
            // Configuration de sécurité pour les sessions
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Strict');
        }

        // Démarrage de la session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        self::$started = true;

        // Régénération de l'ID de session pour prévenir la fixation
        if (!self::has('session_started')) {
            session_regenerate_id(true);
            self::set('session_started', time());
        }

        // Vérification du timeout de session (30 minutes)
        if (self::has('last_activity')) {
            $timeout = 1800; // 30 minutes
            if (time() - self::get('last_activity') > $timeout) {
                self::destroy();
                return;
            }
        }

        self::set('last_activity', time());
    }

    /**
     * Vérifie si une clé existe dans la session
     *
     * @param string $key La clé à vérifier
     * @return bool True si la clé existe
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * Récupère une valeur de la session
     *
     * @param string $key La clé à récupérer
     * @param mixed $default Valeur par défaut si la clé n'existe pas
     * @return mixed La valeur ou la valeur par défaut
     */
    public static function get(string $key, $default = null)
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Définit une valeur dans la session
     *
     * @param string $key La clé
     * @param mixed $value La valeur
     */
    public static function set(string $key, $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * Supprime une clé de la session
     *
     * @param string $key La clé à supprimer
     */
    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Détruit complètement la session
     */
    public static function destroy(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
            session_start();
            session_regenerate_id(true);
            $_SESSION = [];
        }
        self::$started = false;
    }

    /**
     * Définit l'utilisateur connecté dans la session
     *
     * @param array $user Données de l'utilisateur
     */
    public static function setUser(array $user): void
    {
        self::set('user_id', $user['id']);
        self::set('user_uuid', $user['uuid']);
        self::set('user_nom', $user['nom']);
        self::set('user_prenom', $user['prenom']);
        self::set('user_email', $user['email']);
        self::set('user_role', $user['role']);
        self::set('user_filiere_departement', $user['filiere_departement']);
        self::set('login_time', time());

        // Régénérer l'ID de session après connexion si la session est active
        if (session_status() === PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
    }

    /**
     * Récupère les données de l'utilisateur connecté
     *
     * @return array|null Données utilisateur ou null si non connecté
     */
    public static function getUser(): ?array
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        return [
            'id' => self::get('user_id'),
            'uuid' => self::get('user_uuid'),
            'nom' => self::get('user_nom'),
            'prenom' => self::get('user_prenom'),
            'email' => self::get('user_email'),
            'role' => self::get('user_role'),
            'filiere_departement' => self::get('user_filiere_departement'),
            'login_time' => self::get('login_time')
        ];
    }

    /**
     * Vérifie si un utilisateur est connecté
     *
     * @return bool True si un utilisateur est connecté
     */
    public static function isLoggedIn(): bool
    {
        return self::has('user_id') && self::get('user_id') !== null;
    }

    /**
     * Vérifie si l'utilisateur connecté est un administrateur
     *
     * @return bool True si l'utilisateur est admin
     */
    public static function isAdmin(): bool
    {
        return self::isLoggedIn() && self::get('user_role') === 'admin';
    }

    /**
     * Vérifie si l'utilisateur connecté est un étudiant
     *
     * @return bool True si l'utilisateur est étudiant
     */
    public static function isStudent(): bool
    {
        return self::isLoggedIn() && self::get('user_role') === 'etudiant';
    }

    /**
     * Vérifie si l'utilisateur connecté est un enseignant
     *
     * @return bool True si l'utilisateur est enseignant
     */
    public static function isTeacher(): bool
    {
        return self::isLoggedIn() && self::get('user_role') === 'enseignant';
    }

    /**
     * Déconnecte l'utilisateur
     */
    public static function logout(): void
    {
        // Supprimer les données utilisateur
        $userKeys = ['user_id', 'user_uuid', 'user_nom', 'user_prenom',
                    'user_email', 'user_role', 'user_filiere_departement', 'login_time'];

        foreach ($userKeys as $key) {
            self::remove($key);
        }

        // Régénérer l'ID de session
        session_regenerate_id(true);
    }

    /**
     * Ajoute un message flash à la session
     *
     * @param string $type Type de message (success, error, warning, info)
     * @param string $message Le message
     */
    public static function flash(string $type, string $message): void
    {
        if (!self::has('flash_messages')) {
            self::set('flash_messages', []);
        }

        $messages = self::get('flash_messages');
        $messages[] = ['type' => $type, 'message' => $message, 'timestamp' => time()];
        self::set('flash_messages', $messages);
    }

    /**
     * Récupère et supprime les messages flash
     *
     * @return array Messages flash
     */
    public static function getFlashMessages(): array
    {
        $messages = self::get('flash_messages', []);
        self::remove('flash_messages');
        return $messages;
    }

    /**
     * Ajoute un message flash de succès
     *
     * @param string $message Le message
     */
    public static function success(string $message): void
    {
        self::flash('success', $message);
    }

    /**
     * Ajoute un message flash d'erreur
     *
     * @param string $message Le message
     */
    public static function error(string $message): void
    {
        self::flash('error', $message);
    }

    /**
     * Ajoute un message flash d'avertissement
     *
     * @param string $message Le message
     */
    public static function warning(string $message): void
    {
        self::flash('warning', $message);
    }

    /**
     * Ajoute un message flash d'information
     *
     * @param string $message Le message
     */
    public static function info(string $message): void
    {
        self::flash('info', $message);
    }

    /**
     * Vérifie si l'utilisateur a une permission spécifique
     *
     * @param string $permission La permission à vérifier
     * @return bool True si l'utilisateur a la permission
     */
    public static function hasPermission(string $permission): bool
    {
        if (!self::isLoggedIn()) {
            return false;
        }

        $role = self::get('user_role');

        switch ($permission) {
            case 'admin':
                return $role === 'admin';

            case 'manage_loans':
                return $role === 'admin';

            case 'manage_books':
                return $role === 'admin';

            case 'view_catalog':
                return in_array($role, ['admin', 'etudiant', 'enseignant']);

            case 'download_reports':
                return in_array($role, ['admin', 'etudiant', 'enseignant']);

            default:
                return false;
        }
    }

    /**
     * Génère un token CSRF et le stocke en session
     *
     * @return string Le token CSRF
     */
    public static function generateCSRFToken(): string
    {
        $token = bin2hex(random_bytes(32));
        self::set('csrf_token', $token);
        return $token;
    }

    /**
     * Vérifie un token CSRF
     *
     * @param string $token Le token à vérifier
     * @return bool True si le token est valide
     */
    public static function verifyCSRFToken(string $token): bool
    {
        $sessionToken = self::get('csrf_token');
        return $sessionToken && hash_equals($sessionToken, $token);
    }

    /**
     * Obtient le token CSRF actuel ou en génère un nouveau
     *
     * @return string Le token CSRF
     */
    public static function getCSRFToken(): string
    {
        if (!self::has('csrf_token')) {
            return self::generateCSRFToken();
        }
        return self::get('csrf_token');
    }

    /**
     * Nettoie les sessions expirées (à appeler périodiquement)
     */
    public static function cleanup(): void
    {
        if (ini_get('session.gc_probability') == 0) {
            session_gc();
        }
    }

    /**
     * Retourne toutes les données de session (pour debug)
     *
     * @return array Données de session
     */
    public static function debug(): array
    {
        self::start();
        return $_SESSION;
    }
}
