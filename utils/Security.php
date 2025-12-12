<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Classe Security - Fonctions de sécurité, validation et sanitisation
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

class Security
{
    // Constantes de validation
    private const PASSWORD_MIN_LENGTH = 8;
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_LOCKOUT_TIME = 900; // 15 minutes

    /**
     * Hache un mot de passe avec bcrypt
     *
     * @param string $password Le mot de passe à hacher
     * @return string Le hash du mot de passe
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Vérifie un mot de passe contre son hash
     *
     * @param string $password Le mot de passe en clair
     * @param string $hash Le hash à vérifier
     * @return bool True si le mot de passe correspond
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Valide une adresse email
     *
     * @param string $email L'email à valider
     * @return bool True si l'email est valide
     */
    public static function validateEmail(string $email): bool
    {
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Valide un mot de passe selon les critères de sécurité
     *
     * @param string $password Le mot de passe à valider
     * @return array Résultat avec 'valid' (bool) et 'errors' (array)
     */
    public static function validatePassword(string $password): array
    {
        $errors = [];

        if (strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $errors[] = "Le mot de passe doit contenir au moins " . self::PASSWORD_MIN_LENGTH . " caractères";
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Le mot de passe doit contenir au moins une lettre majuscule";
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Le mot de passe doit contenir au moins une lettre minuscule";
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Le mot de passe doit contenir au moins un chiffre";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Sanitise une chaîne pour éviter les injections XSS
     *
     * @param string $input La chaîne à sanitiser
     * @return string La chaîne sanitisée
     */
    public static function sanitizeString(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Sanitise une valeur pour utilisation dans une URL
     *
     * @param string $input La chaîne à sanitiser
     * @return string La chaîne sanitisée
     */
    public static function sanitizeUrl(string $input): string
    {
        return filter_var($input, FILTER_SANITIZE_URL);
    }

    /**
     * Valide et sanitise un UUID/matricule
     *
     * @param string $uuid L'UUID à valider
     * @return string|false L'UUID sanitisé ou false si invalide
     */
    public static function validateUUID(string $uuid)
    {
        // Supprime les espaces et caractères indésirables
        $uuid = preg_replace('/[^a-zA-Z0-9]/', '', trim($uuid));

        // Vérifie la longueur (entre 5 et 15 caractères pour les matricules IUC)
        if (strlen($uuid) < 5 || strlen($uuid) > 15) {
            return false;
        }

        return strtoupper($uuid);
    }

    /**
     * Valide un nom ou prénom
     *
     * @param string $name Le nom à valider
     * @return bool True si le nom est valide
     */
    public static function validateName(string $name): bool
    {
        $name = trim($name);

        // Vérification de la longueur (2 à 50 caractères)
        if (strlen($name) < 2 || strlen($name) > 50) {
            return false;
        }

        // Vérification du format (lettres, espaces, tirets, apostrophes)
        return preg_match('/^[a-zA-ZÀ-ÿ\s\-\']+$/', $name);
    }

    /**
     * Valide un code-barre de livre
     *
     * @param string $barcode Le code-barre à valider
     * @return string|false Le code-barre sanitisé ou false si invalide
     */
    public static function validateBarcode(string $barcode)
    {
        $barcode = strtoupper(trim($barcode));

        // Format IUC: IUC + 6 chiffres (ex: IUC001001)
        if (preg_match('/^IUC\d{6}$/', $barcode)) {
            return $barcode;
        }

        return false;
    }

    /**
     * Valide un ISBN
     *
     * @param string $isbn L'ISBN à valider
     * @return string|false L'ISBN formaté ou false si invalide
     */
    public static function validateISBN(string $isbn)
    {
        // Supprime tous les caractères non-numériques sauf les tirets
        $isbn = preg_replace('/[^\d\-X]/', '', strtoupper($isbn));

        // ISBN-10 ou ISBN-13
        if (preg_match('/^\d{3}-?\d{1,5}-?\d{1,7}-?\d{1,6}-?[\dX]$/', $isbn) ||
            preg_match('/^\d{1,5}-?\d{1,7}-?\d{1,6}-?[\dX]$/', $isbn)) {
            return $isbn;
        }

        return false;
    }

    /**
     * Génère un token sécurisé
     *
     * @param int $length Longueur du token
     * @return string Le token généré
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Vérifie si l'adresse IP est dans une liste blanche
     *
     * @param string $ip L'adresse IP à vérifier
     * @param array $whitelist Liste des IP autorisées
     * @return bool True si l'IP est autorisée
     */
    public static function isIPWhitelisted(string $ip, array $whitelist = []): bool
    {
        // Liste blanche par défaut (localhost, réseau local)
        $defaultWhitelist = [
            '127.0.0.1',
            '::1',
            '192.168.0.0/16',
            '10.0.0.0/8',
            '172.16.0.0/12'
        ];

        $fullWhitelist = array_merge($defaultWhitelist, $whitelist);

        foreach ($fullWhitelist as $allowed) {
            if (strpos($allowed, '/') !== false) {
                // Vérification CIDR
                if (self::ipInRange($ip, $allowed)) {
                    return true;
                }
            } else {
                // Vérification directe
                if ($ip === $allowed) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Vérifie si une IP est dans une plage CIDR
     *
     * @param string $ip L'adresse IP
     * @param string $range La plage CIDR
     * @return bool True si l'IP est dans la plage
     */
    private static function ipInRange(string $ip, string $range): bool
    {
        list($network, $mask) = explode('/', $range);

        $ip_long = ip2long($ip);
        $network_long = ip2long($network);
        $mask_long = ((1 << (32 - $mask)) - 1) ^ 0xFFFFFFFF;

        return ($ip_long & $mask_long) === ($network_long & $mask_long);
    }

    /**
     * Enregistre une tentative de connexion échouée
     *
     * @param string $identifier Email ou UUID
     * @param string $ip Adresse IP
     */
    public static function logFailedLogin(string $identifier, string $ip): void
    {
        Session::start();

        $key = 'failed_logins_' . md5($identifier . $ip);
        $attempts = Session::get($key, []);

        $attempts[] = time();

        // Garde seulement les tentatives des dernières 24h
        $attempts = array_filter($attempts, function($time) {
            return $time > (time() - 86400);
        });

        Session::set($key, $attempts);
    }

    /**
     * Vérifie si un utilisateur est bloqué suite à trop de tentatives échouées
     *
     * @param string $identifier Email ou UUID
     * @param string $ip Adresse IP
     * @return array Informations sur le blocage
     */
    public static function isUserBlocked(string $identifier, string $ip): array
    {
        Session::start();

        $key = 'failed_logins_' . md5($identifier . $ip);
        $attempts = Session::get($key, []);

        // Filtre les tentatives récentes
        $recentAttempts = array_filter($attempts, function($time) {
            return $time > (time() - self::LOGIN_LOCKOUT_TIME);
        });

        $isBlocked = count($recentAttempts) >= self::MAX_LOGIN_ATTEMPTS;

        if ($isBlocked) {
            $lastAttempt = max($recentAttempts);
            $unlockTime = $lastAttempt + self::LOGIN_LOCKOUT_TIME;
            $remainingTime = max(0, $unlockTime - time());
        }

        return [
            'blocked' => $isBlocked,
            'attempts' => count($recentAttempts),
            'max_attempts' => self::MAX_LOGIN_ATTEMPTS,
            'unlock_time' => $isBlocked ? $unlockTime : null,
            'remaining_minutes' => $isBlocked ? ceil($remainingTime / 60) : 0
        ];
    }

    /**
     * Efface les tentatives de connexion échouées pour un utilisateur
     *
     * @param string $identifier Email ou UUID
     * @param string $ip Adresse IP
     */
    public static function clearFailedLogins(string $identifier, string $ip): void
    {
        Session::start();
        $key = 'failed_logins_' . md5($identifier . $ip);
        Session::remove($key);
    }

    /**
     * Valide les données d'un formulaire contre les attaques CSRF
     *
     * @param array $data Données du formulaire
     * @return bool True si le token CSRF est valide
     */
    public static function validateCSRF(array $data): bool
    {
        if (!isset($data['csrf_token'])) {
            return false;
        }

        return Session::verifyCSRFToken($data['csrf_token']);
    }

    /**
     * Nettoie et valide les données d'entrée d'un formulaire
     *
     * @param array $data Données brutes
     * @param array $rules Règles de validation
     * @return array Résultat avec 'valid', 'data', 'errors'
     */
    public static function validateFormData(array $data, array $rules): array
    {
        $cleanData = [];
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? '';

            // Pour les champs de mot de passe, on ne doit PAS appliquer htmlspecialchars
            // qui altérerait les caractères spéciaux et casserait la vérification du hash.
            $passwordFields = ['password', 'current_password', 'new_password', 'confirm_password'];

            if (is_string($value)) {
                if (in_array($field, $passwordFields, true)) {
                    $value = trim($value);
                } else {
                    $value = self::sanitizeString($value);
                }
            }

            // Les règles peuvent être fournies sous forme indexée (['required', 'min_length' => 3])
            // ou associative (['required' => true, 'min_length' => 3]).
            foreach ($fieldRules as $ruleKey => $ruleParam) {
                if (is_int($ruleKey)) {
                    $rule = $ruleParam;
                    $params = null;
                } else {
                    $rule = $ruleKey;
                    $params = $ruleParam;
                }

                switch ($rule) {
                    case 'required':
                        if ($value === '' || $value === null) {
                            $errors[$field][] = "Le champ {$field} est requis";
                        }
                        break;

                    case 'email':
                        if ($value !== '' && !self::validateEmail($value)) {
                            $errors[$field][] = "Format d'email invalide";
                        }
                        break;

                    case 'min_length':
                        if ($value !== '' && $params !== null && strlen($value) < $params) {
                            $errors[$field][] = "Minimum {$params} caractères requis";
                        }
                        break;

                    case 'max_length':
                        if ($value !== '' && $params !== null && strlen($value) > $params) {
                            $errors[$field][] = "Maximum {$params} caractères autorisés";
                        }
                        break;

                    case 'name':
                        if ($value !== '' && !self::validateName($value)) {
                            $errors[$field][] = "Format de nom invalide";
                        }
                        break;

                    case 'uuid':
                        if ($value !== '') {
                            $sanitizedUuid = self::validateUUID($value);
                            if ($sanitizedUuid === false) {
                                $errors[$field][] = "Format de matricule invalide";
                            } else {
                                $value = $sanitizedUuid;
                            }
                        }
                        break;

                    case 'barcode':
                        if ($value !== '') {
                            $sanitizedBarcode = self::validateBarcode($value);
                            if ($sanitizedBarcode === false) {
                                $errors[$field][] = "Format de code-barre invalide";
                            } else {
                                $value = $sanitizedBarcode;
                            }
                        }
                        break;
                }
            }

            $cleanData[$field] = $value;
        }

        return [
            'valid' => empty($errors),
            'data' => $cleanData,
            'errors' => $errors
        ];
    }

    /**
     * Vérifie les permissions d'accès à une page
     *
     * @param string $requiredRole Rôle requis
     * @param bool $redirect Rediriger si accès refusé
     * @return bool True si l'accès est autorisé
     */
    public static function checkAccess(string $requiredRole, bool $redirect = true): bool
    {
        if (!Session::isLoggedIn()) {
            if ($redirect) {
                header('Location: ../public/index.php?page=login');
                exit;
            }
            return false;
        }

        $userRole = Session::get('user_role');
        $hasAccess = false;

        switch ($requiredRole) {
            case 'admin':
                $hasAccess = $userRole === 'admin';
                break;
            case 'student':
                $hasAccess = $userRole === 'etudiant';
                break;
            case 'teacher':
                $hasAccess = $userRole === 'enseignant';
                break;
            case 'user':
                $hasAccess = in_array($userRole, ['etudiant', 'enseignant']);
                break;
            case 'any':
                $hasAccess = true;
                break;
        }

        if (!$hasAccess && $redirect) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        return $hasAccess;
    }

    /**
     * Génère un identifiant unique sécurisé
     *
     * @param string $prefix Préfixe optionnel
     * @return string L'identifiant généré
     */
    public static function generateSecureId(string $prefix = ''): string
    {
        $timestamp = time();
        $random = bin2hex(random_bytes(8));

        return $prefix . $timestamp . $random;
    }

    /**
     * Encode de manière sécurisée des données pour transmission
     *
     * @param mixed $data Données à encoder
     * @return string Données encodées
     */
    public static function encodeData($data): string
    {
        return base64_encode(json_encode($data));
    }

    /**
     * Décode de manière sécurisée des données reçues
     *
     * @param string $encodedData Données encodées
     * @return mixed|false Données décodées ou false si erreur
     */
    public static function decodeData(string $encodedData)
    {
        $decoded = base64_decode($encodedData);
        if ($decoded === false) {
            return false;
        }

        return json_decode($decoded, true);
    }

    /**
     * Log une action de sécurité
     *
     * @param string $action Action effectuée
     * @param string $details Détails de l'action
     * @param string $level Niveau (info, warning, error)
     */
    public static function logSecurityEvent(string $action, string $details = '', string $level = 'info'): void
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'user_id' => Session::get('user_id', 'anonymous'),
            'action' => $action,
            'details' => $details,
            'level' => $level
        ];

        // En production, écrire dans un fichier de log sécurisé
        error_log("SECURITY [{$level}]: " . json_encode($logEntry));
    }
}
