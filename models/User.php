<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Modèle User - Gestion des utilisateurs
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Security.php';

class User
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Authentifie un utilisateur par email et mot de passe
     *
     * @param string $email Email de l'utilisateur
     * @param string $password Mot de passe en clair
     * @return array|false Données utilisateur ou false si échec
     */
    public function authenticate(string $email, string $password)
    {
        try {
            $sql = "SELECT id, uuid, nom, prenom, email, password, role, filiere_departement, date_inscription
                   FROM users
                   WHERE email = ? AND password IS NOT NULL
                   LIMIT 1";

            $user = $this->db->fetch($sql, [$email]);

            if ($user && Security::verifyPassword($password, $user['password'])) {
                // Supprimer le password du retour pour sécurité
                unset($user['password']);

                // Log de connexion réussie
                $this->logUserActivity($user['id'], 'LOGIN_SUCCESS', 'Connexion réussie');

                return $user;
            }

            return false;

        } catch (Exception $e) {
            error_log("User Authentication Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Authentifie un utilisateur par UUID et mot de passe
     *
     * @param string $uuid UUID/matricule de l'utilisateur
     * @param string $password Mot de passe en clair
     * @return array|false Données utilisateur ou false si échec
     */
    public function authenticateByUUID(string $uuid, string $password)
    {
        try {
            $sql = "SELECT id, uuid, nom, prenom, email, password, role, filiere_departement, date_inscription
                   FROM users
                   WHERE uuid = ? AND password IS NOT NULL
                   LIMIT 1";

            $user = $this->db->fetch($sql, [$uuid]);

            if ($user && Security::verifyPassword($password, $user['password'])) {
                unset($user['password']);
                $this->logUserActivity($user['id'], 'LOGIN_SUCCESS', 'Connexion réussie par UUID');
                return $user;
            }

            return false;

        } catch (Exception $e) {
            error_log("User UUID Authentication Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère un utilisateur par son ID
     *
     * @param int $id ID de l'utilisateur
     * @return array|false Données utilisateur ou false si introuvable
     */
    public function findById(int $id)
    {
        try {
            $sql = "SELECT id, uuid, nom, prenom, email, role, filiere_departement, date_inscription, created_at
                   FROM users
                   WHERE id = ?
                   LIMIT 1";

            return $this->db->fetch($sql, [$id]);

        } catch (Exception $e) {
            error_log("User FindById Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère un utilisateur par son UUID
     *
     * @param string $uuid UUID de l'utilisateur
     * @return array|false Données utilisateur ou false si introuvable
     */
    public function findByUUID(string $uuid)
    {
        try {
            $sql = "SELECT id, uuid, nom, prenom, email, role, filiere_departement, date_inscription, created_at
                   FROM users
                   WHERE uuid = ?
                   LIMIT 1";

            return $this->db->fetch($sql, [$uuid]);

        } catch (Exception $e) {
            error_log("User FindByUUID Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère un utilisateur par son email
     *
     * @param string $email Email de l'utilisateur
     * @return array|false Données utilisateur ou false si introuvable
     */
    public function findByEmail(string $email)
    {
        try {
            $sql = "SELECT id, uuid, nom, prenom, email, role, filiere_departement, date_inscription, created_at
                   FROM users
                   WHERE email = ?
                   LIMIT 1";

            return $this->db->fetch($sql, [$email]);

        } catch (Exception $e) {
            error_log("User FindByEmail Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Crée un nouvel utilisateur
     *
     * @param array $userData Données de l'utilisateur
     * @return array Résultat avec 'success' et 'user_id' ou 'error'
     */
    public function create(array $userData): array
    {
        try {
            // Validation des données
            $validation = $this->validateUserData($userData, true);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }

            $cleanData = $validation['data'];

            // Vérification de l'unicité de l'email et UUID
            if ($this->findByEmail($cleanData['email'])) {
                return ['success' => false, 'error' => 'Cette adresse email est déjà utilisée'];
            }

            if ($this->findByUUID($cleanData['uuid'])) {
                return ['success' => false, 'error' => 'Ce matricule est déjà utilisé'];
            }

            // Hash du mot de passe
            $hashedPassword = Security::hashPassword($cleanData['password']);

            $sql = "INSERT INTO users (uuid, nom, prenom, email, password, role, filiere_departement)
                   VALUES (?, ?, ?, ?, ?, ?, ?)";

            $userId = $this->db->insert($sql, [
                $cleanData['uuid'],
                $cleanData['nom'],
                $cleanData['prenom'],
                $cleanData['email'],
                $hashedPassword,
                $cleanData['role'],
                $cleanData['filiere_departement']
            ]);

            $this->logUserActivity($userId, 'USER_CREATED', 'Utilisateur créé');

            return ['success' => true, 'user_id' => $userId];

        } catch (Exception $e) {
            error_log("User Create Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la création de l\'utilisateur'];
        }
    }

    /**
     * Met à jour un utilisateur
     *
     * @param int $id ID de l'utilisateur
     * @param array $userData Nouvelles données
     * @return array Résultat avec 'success' ou 'error'
     */
    public function update(int $id, array $userData): array
    {
        try {
            // Validation des données
            $validation = $this->validateUserData($userData, false);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }

            $cleanData = $validation['data'];

            // Construire la requête de mise à jour dynamiquement
            $updateFields = [];
            $params = [];

            foreach ($cleanData as $field => $value) {
                // Gestion spéciale du mot de passe et autres champs
                if ($field === 'password') {
                    $updateFields[] = "password = ?";
                    $params[] = Security::hashPassword($value);
                } elseif (!empty($value)) {
                    $updateFields[] = "$field = ?";
                    $params[] = $value;
                }
            }

            if (empty($updateFields)) {
                return ['success' => false, 'error' => 'Aucune donnée à mettre à jour'];
            }

            $updateFields[] = "updated_at = CURRENT_TIMESTAMP";
            $params[] = $id;

            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";

            $affectedRows = $this->db->update($sql, $params);

            if ($affectedRows > 0) {
                $this->logUserActivity($id, 'USER_UPDATED', 'Données utilisateur mises à jour');
                return ['success' => true];
            }

            return ['success' => false, 'error' => 'Aucune modification effectuée'];

        } catch (Exception $e) {
            error_log("User Update Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la mise à jour'];
        }
    }

    /**
     * Supprime un utilisateur (soft delete en marquant comme inactif)
     *
     * @param int $id ID de l'utilisateur
     * @return bool True si suppression réussie
     */
    public function delete(int $id): bool
    {
        try {
            // Vérifier que l'utilisateur n'a pas d'emprunts en cours
            $activeLoans = $this->db->fetch(
                "SELECT COUNT(*) as count FROM emprunts WHERE user_id = ? AND date_retour_reel IS NULL",
                [$id]
            );

            if ($activeLoans['count'] > 0) {
                return false; // Ne peut pas supprimer un utilisateur avec des emprunts actifs
            }

            // Marquer comme supprimé (modification de l'email pour éviter les conflits)
            $sql = "UPDATE users SET
                   email = CONCAT(email, '_deleted_', UNIX_TIMESTAMP()),
                   uuid = CONCAT(uuid, '_deleted_', UNIX_TIMESTAMP()),
                   updated_at = CURRENT_TIMESTAMP
                   WHERE id = ?";

            $result = $this->db->update($sql, [$id]) > 0;

            if ($result) {
                $this->logUserActivity($id, 'USER_DELETED', 'Utilisateur supprimé');
            }

            return $result;

        } catch (Exception $e) {
            error_log("User Delete Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère la liste des utilisateurs avec filtrage et pagination
     *
     * @param array $filters Filtres de recherche
     * @param int $page Page actuelle
     * @param int $limit Nombre d'éléments par page
     * @return array Résultats avec données et métadonnées de pagination
     */
    public function getUsers(array $filters = [], int $page = 1, int $limit = 20): array
    {
        try {
            $offset = ($page - 1) * $limit;
            $conditions = [];
            $params = [];

            // Construction des conditions WHERE
            if (!empty($filters['role'])) {
                $conditions[] = "role = ?";
                $params[] = $filters['role'];
            }

            if (!empty($filters['search'])) {
                $search = '%' . $filters['search'] . '%';
                $conditions[] = "(nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR uuid LIKE ?)";
                $params = array_merge($params, [$search, $search, $search, $search]);
            }

            if (!empty($filters['filiere'])) {
                $conditions[] = "filiere_departement LIKE ?";
                $params[] = '%' . $filters['filiere'] . '%';
            }

            // Exclure les utilisateurs supprimés
            $conditions[] = "email NOT LIKE '%_deleted_%'";

            $whereClause = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

            // Requête principale
            $sql = "SELECT id, uuid, nom, prenom, email, role, filiere_departement, date_inscription, created_at
                   FROM users
                   $whereClause
                   ORDER BY nom, prenom
                   LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $users = $this->db->fetchAll($sql, $params);

            // Compte total pour pagination
            $countSql = "SELECT COUNT(*) as total FROM users $whereClause";
            $countParams = array_slice($params, 0, -2); // Enlever LIMIT et OFFSET
            $total = $this->db->fetch($countSql, $countParams)['total'];

            return [
                'users' => $users,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ];

        } catch (Exception $e) {
            error_log("User GetUsers Error: " . $e->getMessage());
            return ['users' => [], 'pagination' => []];
        }
    }

    /**
     * Récupère les statistiques des utilisateurs
     *
     * @return array Statistiques
     */
    public function getStats(): array
    {
        try {
            $sql = "SELECT
                       SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admins,
                       SUM(CASE WHEN role = 'enseignant' THEN 1 ELSE 0 END) as total_enseignants,
                       SUM(CASE WHEN role = 'etudiant' THEN 1 ELSE 0 END) as total_etudiants,
                       COUNT(*) as total_users,
                       SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as nouveaux_aujourd_hui,
                       SUM(CASE WHEN created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as nouveaux_semaine
                   FROM users
                   WHERE email NOT LIKE '%_deleted_%'";

            return $this->db->fetch($sql) ?: [];

        } catch (Exception $e) {
            error_log("User GetStats Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Valide les données d'un utilisateur
     *
     * @param array $data Données à valider
     * @param bool $isCreation True si c'est une création (tous les champs requis)
     * @return array Résultat de validation
     */
    private function validateUserData(array $data, bool $isCreation = false): array
    {
        $rules = [
            'uuid' => ['uuid'],
            'nom' => ['name'],
            'prenom' => ['name'],
            'email' => ['email'],
            'role' => [],
            'filiere_departement' => ['max_length' => 100]
        ];

        if ($isCreation) {
            $rules['uuid'][] = 'required';
            $rules['nom'][] = 'required';
            $rules['prenom'][] = 'required';
            $rules['email'][] = 'required';
            $rules['password'] = ['required', 'min_length' => 8];
            $rules['role'][] = 'required';
        }

        $validation = Security::validateFormData($data, $rules);

        // Validation spécifique du rôle
        if (!empty($data['role'])) {
            $validRoles = ['admin', 'enseignant', 'etudiant'];
            if (!in_array($data['role'], $validRoles)) {
                $validation['errors']['role'][] = 'Rôle invalide';
                $validation['valid'] = false;
            }
        }

        return $validation;
    }

    /**
     * Change le mot de passe d'un utilisateur
     *
     * @param int $userId ID de l'utilisateur
     * @param string $currentPassword Mot de passe actuel
     * @param string $newPassword Nouveau mot de passe
     * @return array Résultat
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        try {
            // Vérifier le mot de passe actuel
            $user = $this->db->fetch("SELECT password FROM users WHERE id = ?", [$userId]);
            if (!$user || !Security::verifyPassword($currentPassword, $user['password'])) {
                return ['success' => false, 'error' => 'Mot de passe actuel incorrect'];
            }

            // Valider le nouveau mot de passe
            $passwordValidation = Security::validatePassword($newPassword);
            if (!$passwordValidation['valid']) {
                return ['success' => false, 'errors' => $passwordValidation['errors']];
            }

            // Mettre à jour le mot de passe
            $hashedPassword = Security::hashPassword($newPassword);
            $sql = "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";

            $result = $this->db->update($sql, [$hashedPassword, $userId]) > 0;

            if ($result) {
                $this->logUserActivity($userId, 'PASSWORD_CHANGED', 'Mot de passe modifié');
                return ['success' => true];
            }

            return ['success' => false, 'error' => 'Erreur lors de la modification'];

        } catch (Exception $e) {
            error_log("User ChangePassword Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur système'];
        }
    }

    /**
     * Enregistre une activité utilisateur dans les logs
     *
     * @param int $userId ID de l'utilisateur
     * @param string $action Action effectuée
     * @param string $details Détails de l'action
     */
    private function logUserActivity(int $userId, string $action, string $details = ''): void
    {
        try {
            $sql = "INSERT INTO logs_activite (user_id, action, table_concernee, enregistrement_id, details, ip_address, user_agent)
                   VALUES (?, ?, 'users', ?, ?, ?, ?)";

            $this->db->insert($sql, [
                $userId,
                $action,
                $userId,
                json_encode(['details' => $details]),
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("User Activity Log Error: " . $e->getMessage());
        }
    }

    /**
     * Vérifie si un utilisateur peut emprunter (pas trop d'emprunts actifs)
     *
     * @param int $userId ID de l'utilisateur
     * @return array Statut avec 'can_borrow' et 'active_loans_count'
     */
    public function canBorrow(int $userId): array
    {
        try {
            $sql = "SELECT COUNT(*) as active_loans
                   FROM emprunts
                   WHERE user_id = ? AND date_retour_reel IS NULL";

            $result = $this->db->fetch($sql, [$userId]);
            $activeLoans = $result['active_loans'] ?? 0;

            // Limite : 5 emprunts maximum par utilisateur
            $maxLoans = 5;

            return [
                'can_borrow' => $activeLoans < $maxLoans,
                'active_loans_count' => $activeLoans,
                'max_loans' => $maxLoans
            ];

        } catch (Exception $e) {
            error_log("User CanBorrow Error: " . $e->getMessage());
            return ['can_borrow' => false, 'active_loans_count' => 0, 'max_loans' => 5];
        }
    }
}
