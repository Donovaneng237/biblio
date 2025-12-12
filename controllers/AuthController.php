<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Contrôleur AuthController - Gestion de l'authentification et des rôles
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Session.php';
require_once __DIR__ . '/../utils/Security.php';

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
        Session::start();
    }

    /**
     * Affiche la page de connexion
     */
    public function showLogin(): void
    {
        // Rediriger si déjà connecté
        if (Session::isLoggedIn()) {
            $this->redirectToDashboard();
            return;
        }

        $data = [
            'title' => 'Connexion - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages(),
            'no_layout' => true
        ];

        $this->renderView('auth/login', $data);
    }

    /**
     * Traite la tentative de connexion
     */
    public function processLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        try {
            $postData = $_POST;

            // Validation CSRF
            if (!Security::validateCSRF($postData)) {
                Session::error('Token de sécurité invalide. Veuillez réessayer.');
                header('Location: index.php?page=login');
                exit;
            }

            // Nettoyage et validation des données
            $validation = Security::validateFormData($postData, [
                'login' => ['required', 'min_length' => 3],
                'password' => ['required', 'min_length' => 1]
            ]);

            if (!$validation['valid']) {
                Session::error('Données de connexion invalides.');
                header('Location: index.php?page=login');
                exit;
            }

            $cleanData = $validation['data'];
            $login = $cleanData['login'];
            $password = $cleanData['password'];
            $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

            // Vérification du blocage temporaire
            $blockStatus = Security::isUserBlocked($login, $clientIP);
            if ($blockStatus['blocked']) {
                Session::error("Compte temporairement bloqué. Réessayez dans {$blockStatus['remaining_minutes']} minute(s).");
                header('Location: index.php?page=login');
                exit;
            }

            // Tentative d'authentification par email d'abord, puis par UUID
            $user = null;

            // Si le login ressemble à un email
            if (Security::validateEmail($login)) {
                $user = $this->userModel->authenticate($login, $password);
            }

            // Si pas trouvé par email, essayer par UUID/matricule
            if (!$user) {
                $sanitizedUUID = Security::validateUUID($login);
                if ($sanitizedUUID) {
                    $user = $this->userModel->authenticateByUUID($sanitizedUUID, $password);
                }
            }

            if ($user) {
                // Connexion réussie
                Security::clearFailedLogins($login, $clientIP);

                // Enregistrer l'utilisateur en session
                Session::setUser($user);

                // Message de bienvenue personnalisé
                $welcomeMessage = $this->getWelcomeMessage($user);
                Session::success($welcomeMessage);

                // Log de sécurité
                Security::logSecurityEvent('LOGIN_SUCCESS',
                    "Utilisateur: {$user['nom']} {$user['prenom']} ({$user['role']})", 'info');

                // Redirection selon le rôle
                $this->redirectToDashboard();

            } else {
                // Échec de connexion
                Security::logFailedLogin($login, $clientIP);
                Security::logSecurityEvent('LOGIN_FAILED',
                    "Tentative échouée avec login: $login", 'warning');

                Session::error('Email/matricule ou mot de passe incorrect.');
                header('Location: index.php?page=login');
                exit;
            }

        } catch (Exception $e) {
            error_log("AuthController Login Error: " . $e->getMessage());
            Session::error('Erreur système lors de la connexion. Veuillez contacter l\'administrateur.');
            header('Location: index.php?page=login');
            exit;
        }
    }

    /**
     * Déconnecte l'utilisateur
     */
    public function logout(): void
    {
        $user = Session::getUser();

        if ($user) {
            Security::logSecurityEvent('LOGOUT',
                "Utilisateur: {$user['nom']} {$user['prenom']}", 'info');
        }

        Session::logout();
        Session::success('Vous avez été déconnecté avec succès.');

        header('Location: index.php?page=login');
        exit;
    }

    /**
     * Affiche la page de profil utilisateur
     */
    public function showProfile(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: index.php?page=login');
            exit;
        }

        $user = Session::getUser();
        $userDetails = $this->userModel->findById($user['id']);

        if (!$userDetails) {
            Session::error('Profil utilisateur introuvable.');
            header('Location: index.php?page=dashboard');
            exit;
        }

        // Récupérer les statistiques de l'utilisateur si c'est un étudiant/enseignant
        $userStats = [];
        if (in_array($user['role'], ['etudiant', 'enseignant'])) {
            $loanModel = new Loan();
            $userStats = [
                'loan_history' => $loanModel->getUserLoanHistory($user['id'], 1, 5),
                'overdue_info' => $loanModel->hasOverdueLoans($user['id'])
            ];
        }

        $data = [
            'title' => 'Mon Profil - Papyrus IUC',
            'user' => $userDetails,
            'user_stats' => $userStats,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('user/profile', $data);
    }

    /**
     * Traite la mise à jour du profil
     */
    public function updateProfile(): void
    {
        if (!Session::isLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        try {
            $postData = $_POST;
            $userId = Session::get('user_id');

            // Validation CSRF
            if (!Security::validateCSRF($postData)) {
                Session::error('Token de sécurité invalide.');
                header('Location: index.php?page=profile');
                exit;
            }

            // Validation des données (seuls certains champs modifiables)
            $allowedFields = ['nom', 'prenom'];
            $updateData = [];

            foreach ($allowedFields as $field) {
                if (isset($postData[$field]) && !empty(trim($postData[$field]))) {
                    $updateData[$field] = trim($postData[$field]);
                }
            }

            if (empty($updateData)) {
                Session::warning('Aucune modification détectée.');
                header('Location: index.php?page=profile');
                exit;
            }

            $result = $this->userModel->update($userId, $updateData);

            if ($result['success']) {
                // Mettre à jour la session
                foreach ($updateData as $field => $value) {
                    Session::set('user_' . $field, $value);
                }

                Session::success('Profil mis à jour avec succès.');
            } else {
                Session::error($result['error'] ?? 'Erreur lors de la mise à jour.');
            }

        } catch (Exception $e) {
            error_log("AuthController UpdateProfile Error: " . $e->getMessage());
            Session::error('Erreur système lors de la mise à jour.');
        }

        header('Location: index.php?page=profile');
        exit;
    }

    /**
     * Affiche la page de changement de mot de passe
     */
    public function showChangePassword(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: index.php?page=login');
            exit;
        }

        $data = [
            'title' => 'Changer le mot de passe - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('user/change_password', $data);
    }

    /**
     * Traite le changement de mot de passe
     */
    public function processChangePassword(): void
    {
        if (!Session::isLoggedIn() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        try {
            $postData = $_POST;
            $userId = Session::get('user_id');

            // Validation CSRF
            if (!Security::validateCSRF($postData)) {
                Session::error('Token de sécurité invalide.');
                header('Location: index.php?page=change-password');
                exit;
            }

            // Validation des données
            $validation = Security::validateFormData($postData, [
                'current_password' => ['required'],
                'new_password' => ['required', 'min_length' => 8],
                'confirm_password' => ['required']
            ]);

            if (!$validation['valid']) {
                Session::error('Données invalides.');
                header('Location: index.php?page=change-password');
                exit;
            }

            $cleanData = $validation['data'];

            // Vérifier que les nouveaux mots de passe correspondent
            if ($cleanData['new_password'] !== $cleanData['confirm_password']) {
                Session::error('Les nouveaux mots de passe ne correspondent pas.');
                header('Location: index.php?page=change-password');
                exit;
            }

            // Valider la force du nouveau mot de passe
            $passwordValidation = Security::validatePassword($cleanData['new_password']);
            if (!$passwordValidation['valid']) {
                Session::error('Mot de passe trop faible: ' . implode(', ', $passwordValidation['errors']));
                header('Location: index.php?page=change-password');
                exit;
            }

            // Changer le mot de passe
            $result = $this->userModel->changePassword(
                $userId,
                $cleanData['current_password'],
                $cleanData['new_password']
            );

            if ($result['success']) {
                Security::logSecurityEvent('PASSWORD_CHANGED',
                    "Mot de passe modifié par l'utilisateur", 'info');
                Session::success('Mot de passe modifié avec succès.');
                header('Location: index.php?page=profile');
            } else {
                Session::error($result['error'] ?? 'Erreur lors du changement de mot de passe.');
                header('Location: index.php?page=change-password');
            }

        } catch (Exception $e) {
            error_log("AuthController ChangePassword Error: " . $e->getMessage());
            Session::error('Erreur système lors du changement de mot de passe.');
            header('Location: index.php?page=change-password');
        }

        exit;
    }

    /**
     * Middleware: Vérifie que l'utilisateur est connecté
     */
    public static function requireLogin(): void
    {
        if (!Session::isLoggedIn()) {
            Session::error('Vous devez être connecté pour accéder à cette page.');
            header('Location: index.php?page=login');
            exit;
        }
    }

    /**
     * Middleware: Vérifie que l'utilisateur a le rôle admin
     */
    public static function requireAdmin(): void
    {
        self::requireLogin();

        if (!Session::isAdmin()) {
            Session::error('Accès refusé. Droits administrateur requis.');
            header('Location: index.php?page=access-denied');
            exit;
        }
    }

    /**
     * Middleware: Vérifie que l'utilisateur est étudiant ou enseignant
     */
    public static function requireUser(): void
    {
        self::requireLogin();

        if (!Session::isStudent() && !Session::isTeacher()) {
            Session::error('Accès refusé.');
            header('Location: index.php?page=access-denied');
            exit;
        }
    }

    /**
     * Affiche la page d'accès refusé
     */
    public function showAccessDenied(): void
    {
        $data = [
            'title' => 'Accès Refusé - Papyrus IUC',
            'user' => Session::getUser(),
            'flash_messages' => Session::getFlashMessages()
        ];

        http_response_code(403);
        $this->renderView('error/access_denied', $data);
    }

    /**
     * Redirige vers le dashboard approprié selon le rôle
     */
    private function redirectToDashboard(): void
    {
        $role = Session::get('user_role');

        switch ($role) {
            case 'admin':
                header('Location: index.php?page=admin-dashboard');
                break;

            case 'etudiant':
            case 'enseignant':
                header('Location: index.php?page=catalog');
                break;

            default:
                header('Location: index.php?page=login');
                break;
        }
        exit;
    }

    /**
     * Génère un message de bienvenue personnalisé
     */
    private function getWelcomeMessage(array $user): string
    {
        $timeOfDay = $this->getTimeOfDay();
        $roleLabel = $this->getRoleLabel($user['role']);

        return "{$timeOfDay}, {$user['prenom']} ! Bienvenue dans l'espace {$roleLabel} de Papyrus.";
    }

    /**
     * Retourne le moment de la journée
     */
    private function getTimeOfDay(): string
    {
        $hour = (int)date('H');

        if ($hour >= 5 && $hour < 12) {
            return 'Bonjour';
        } elseif ($hour >= 12 && $hour < 17) {
            return 'Bon après-midi';
        } else {
            return 'Bonsoir';
        }
    }

    /**
     * Retourne le label du rôle en français
     */
    private function getRoleLabel(string $role): string
    {
        switch ($role) {
            case 'admin':
                return 'Administrateur';
            case 'enseignant':
                return 'Enseignant';
            case 'etudiant':
                return 'Étudiant';
            default:
                return 'Utilisateur';
        }
    }

    /**
     * Rend une vue avec les données
     */
    private function renderView(string $view, array $data = []): void
    {
        // Données globales disponibles dans toutes les vues
        $data['current_user'] = Session::getUser();
        $data['is_logged_in'] = Session::isLoggedIn();
        $data['is_admin'] = Session::isAdmin();
        $data['app_name'] = 'Papyrus - IUC';
        $data['current_year'] = date('Y');

        // Extraction des données pour les rendre disponibles dans la vue
        extract($data);

        // Buffer de sortie pour capturer le contenu de la vue
        ob_start();

        $viewFile = __DIR__ . "/../views/{$view}.php";

        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            // Vue par défaut en cas d'erreur
            echo "<div class='error'>Vue non trouvée: {$view}</div>";
        }

        $content = ob_get_clean();
        echo $content;
    }

    /**
     * Vérifie les permissions d'accès à une action
     */
    public function checkPermission(string $action): bool
    {
        if (!Session::isLoggedIn()) {
            return false;
        }

        $userRole = Session::get('user_role');

        $permissions = [
            'view_catalog' => ['admin', 'etudiant', 'enseignant'],
            'manage_users' => ['admin'],
            'manage_books' => ['admin'],
            'manage_loans' => ['admin'],
            'view_statistics' => ['admin'],
            'download_reports' => ['admin', 'etudiant', 'enseignant'],
            'change_password' => ['admin', 'etudiant', 'enseignant'],
            'view_profile' => ['admin', 'etudiant', 'enseignant']
        ];

        return isset($permissions[$action]) && in_array($userRole, $permissions[$action]);
    }

    /**
     * Retourne les statistiques de connexion (pour admin)
     */
    public function getConnectionStats(): array
    {
        if (!Session::isAdmin()) {
            return [];
        }

        try {
            $db = Database::getInstance();

            $stats = $db->fetch("
                SELECT
                    COUNT(CASE WHEN action = 'LOGIN_SUCCESS' AND created_at >= CURDATE() THEN 1 END) as connexions_aujourd_hui,
                    COUNT(CASE WHEN action = 'LOGIN_SUCCESS' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as connexions_semaine,
                    COUNT(CASE WHEN action = 'LOGIN_FAILED' AND created_at >= CURDATE() THEN 1 END) as echecs_aujourd_hui
                FROM logs_activite
                WHERE action IN ('LOGIN_SUCCESS', 'LOGIN_FAILED')
            ");

            return $stats ?: [];

        } catch (Exception $e) {
            error_log("AuthController GetConnectionStats Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Affiche la page de mot de passe oublié
     */
    public function showForgotPassword(): void
    {
        // Rediriger si déjà connecté
        if (Session::isLoggedIn()) {
            $this->redirectToDashboard();
            return;
        }

        $data = [
            'title' => 'Mot de passe oublié - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages(),
            'no_layout' => true
        ];

        $this->renderView('auth/forgot_password', $data);
    }

    /**
     * Envoie le lien de réinitialisation du mot de passe
     */
    public function sendPasswordResetLink(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirectToDashboard();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=forgot-password');
            exit;
        }

        try {
            $postData = $_POST;

            // Validation CSRF
            if (!Security::validateCSRF($postData)) {
                Session::error('Token de sécurité invalide. Veuillez réessayer.');
                header('Location: index.php?page=forgot-password');
                exit;
            }

            // Validation de l'email
            $email = trim($postData['email'] ?? '');
            if (empty($email) || !Security::validateEmail($email)) {
                Session::error('Veuillez entrer une adresse email valide.');
                header('Location: index.php?page=forgot-password');
                exit;
            }

            // Vérifier si l'utilisateur existe
            $user = $this->userModel->findByEmail($email);
            if (!$user) {
                // Pour des raisons de sécurité, on ne révèle pas si l'email existe ou non
                Session::success('Si cet email est associé à un compte, vous recevrez un lien de réinitialisation.');
                header('Location: index.php?page=forgot-password');
                exit;
            }

            // Générer un token de réinitialisation (valide pendant 1 heure)
            $resetToken = Security::generateToken(32);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Stocker le token dans la base de données (simulé ici avec la session pour simplification)
            // Dans une vraie application, vous auriez une table password_resets
            $_SESSION['password_reset_token'] = $resetToken;
            $_SESSION['password_reset_email'] = $email;
            $_SESSION['password_reset_expires'] = $expiresAt;

            // Envoyer l'email avec le lien de réinitialisation
            // Dans une vraie application, vous utiliseriez PHPMailer ou SwiftMailer
            $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/papyrus/public/index.php?page=reset-password&token=" . $resetToken . "&email=" . urlencode($email);

            // Pour cette démonstration, nous allons simplement afficher un message de succès
            // Dans une vraie application, vous enverriez un email avec le lien
            Session::success("Un lien de réinitialisation a été envoyé à votre adresse email. Veuillez vérifier votre boîte de réception.");
            
            // En production, vous enverriez un vrai email avec le lien
            /*
            $subject = "Réinitialisation de votre mot de passe - Papyrus IUC";
            $message = "Bonjour " . $user['prenom'] . ",\n\n" .
                      "Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour créer un nouveau mot de passe :\n\n" .
                      $resetLink . "\n\n" .
                      "Ce lien sera valide pendant 1 heure.\n\n" .
                      "Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.\n\n" .
                      "Cordialement,\n" .
                      "L'équipe Papyrus IUC";
            mail($email, $subject, $message);
            */

            header('Location: index.php?page=forgot-password');
            exit;

        } catch (Exception $e) {
            error_log("AuthController ForgotPassword Error: " . $e->getMessage());
            Session::error('Erreur système lors de la demande de réinitialisation. Veuillez contacter l\'administrateur.');
            header('Location: index.php?page=forgot-password');
            exit;
        }
    }

    /**
     * Affiche le formulaire de réinitialisation du mot de passe
     */
    public function showPasswordResetForm(): void
    {
        // Rediriger si déjà connecté
        if (Session::isLoggedIn()) {
            $this->redirectToDashboard();
            return;
        }

        // Vérifier le token et l'email
        $token = $_GET['token'] ?? '';
        $email = $_GET['email'] ?? '';

        if (empty($token) || empty($email)) {
            Session::error('Lien de réinitialisation invalide.');
            header('Location: index.php?page=login');
            exit;
        }

        // Vérifier si le token est valide
        $storedToken = $_SESSION['password_reset_token'] ?? '';
        $storedEmail = $_SESSION['password_reset_email'] ?? '';
        $expiresAt = $_SESSION['password_reset_expires'] ?? '';

        if ($token !== $storedToken || $email !== $storedEmail || empty($expiresAt)) {
            Session::error('Lien de réinitialisation invalide.');
            header('Location: index.php?page=login');
            exit;
        }

        // Vérifier si le token n'a pas expiré
        if (strtotime($expiresAt) < time()) {
            Session::error('Le lien de réinitialisation a expiré. Veuillez faire une nouvelle demande.');
            header('Location: index.php?page=forgot-password');
            exit;
        }

        $data = [
            'title' => 'Réinitialiser le mot de passe - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages(),
            'token' => $token,
            'email' => $email,
            'no_layout' => true
        ];

        $this->renderView('auth/reset_password', $data);
    }

    /**
     * Traite la réinitialisation du mot de passe
     */
    public function processPasswordReset(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirectToDashboard();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        try {
            $postData = $_POST;

            // Validation CSRF
            if (!Security::validateCSRF($postData)) {
                Session::error('Token de sécurité invalide. Veuillez réessayer.');
                header('Location: index.php?page=login');
                exit;
            }

            // Récupérer les données
            $token = $postData['token'] ?? '';
            $email = $postData['email'] ?? '';
            $password = $postData['password'] ?? '';
            $confirmPassword = $postData['confirm_password'] ?? '';

            // Vérifier si tous les champs sont remplis
            if (empty($token) || empty($email) || empty($password) || empty($confirmPassword)) {
                Session::error('Tous les champs sont requis.');
                header('Location: index.php?page=reset-password&token=' . urlencode($token) . '&email=' . urlencode($email));
                exit;
            }

            // Vérifier si les mots de passe correspondent
            if ($password !== $confirmPassword) {
                Session::error('Les mots de passe ne correspondent pas.');
                header('Location: index.php?page=reset-password&token=' . urlencode($token) . '&email=' . urlencode($email));
                exit;
            }

            // Valider la force du mot de passe
            $passwordValidation = Security::validatePassword($password);
            if (!$passwordValidation['valid']) {
                Session::error('Mot de passe trop faible: ' . implode(', ', $passwordValidation['errors']));
                header('Location: index.php?page=reset-password&token=' . urlencode($token) . '&email=' . urlencode($email));
                exit;
            }

            // Vérifier si le token est valide
            $storedToken = $_SESSION['password_reset_token'] ?? '';
            $storedEmail = $_SESSION['password_reset_email'] ?? '';
            $expiresAt = $_SESSION['password_reset_expires'] ?? '';

            if ($token !== $storedToken || $email !== $storedEmail || empty($expiresAt)) {
                Session::error('Lien de réinitialisation invalide.');
                header('Location: index.php?page=login');
                exit;
            }

            // Vérifier si le token n'a pas expiré
            if (strtotime($expiresAt) < time()) {
                Session::error('Le lien de réinitialisation a expiré. Veuillez faire une nouvelle demande.');
                header('Location: index.php?page=forgot-password');
                exit;
            }

            // Mettre à jour le mot de passe
            $user = $this->userModel->findByEmail($email);
            if (!$user) {
                Session::error('Utilisateur non trouvé.');
                header('Location: index.php?page=login');
                exit;
            }

            $result = $this->userModel->update($user['id'], ['password' => $password]);
            if (!$result['success']) {
                Session::error($result['error'] ?? 'Erreur lors de la mise à jour du mot de passe.');
                header('Location: index.php?page=reset-password&token=' . urlencode($token) . '&email=' . urlencode($email));
                exit;
            }

            // Supprimer le token de réinitialisation
            unset($_SESSION['password_reset_token']);
            unset($_SESSION['password_reset_email']);
            unset($_SESSION['password_reset_expires']);

            // Log de sécurité
            Security::logSecurityEvent('PASSWORD_RESET', "Mot de passe réinitialisé pour l'utilisateur: {$user['email']}", 'info');

            Session::success('Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.');
            header('Location: index.php?page=login');
            exit;

        } catch (Exception $e) {
            error_log("AuthController ProcessPasswordReset Error: " . $e->getMessage());
            Session::error('Erreur système lors de la réinitialisation du mot de passe. Veuillez contacter l\'administrateur.');
            header('Location: index.php?page=login');
            exit;
        }
    }
}
