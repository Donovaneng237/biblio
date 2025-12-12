<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Routeur Central - Point d'entrée unique de l'application
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

// Configuration des erreurs
error_reporting(E_ALL);
ini_set("display_errors", 0); // Masquer en production
ini_set("log_errors", 1);

// Démarrage de session sécurisée
session_start();

// Autoloading des classes
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../utils/Session.php";
require_once __DIR__ . "/../utils/Security.php";

// Contrôleurs
require_once __DIR__ . "/../controllers/AuthController.php";
require_once __DIR__ . "/../controllers/BookController.php";
require_once __DIR__ . "/../controllers/LoanController.php";

// Initialisation de la session
Session::start();

// Récupération de la page demandée
$page = $_GET["page"] ?? "home";
$action = $_GET["action"] ?? "index";

// Configuration des headers de sécurité
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");

// Routage principal
try {
    switch ($page) {
        // ===== PAGES PUBLIQUES =====

        case "home":
        case "":
            if (Session::isLoggedIn()) {
                // Rediriger vers le dashboard approprié
                $role = Session::get("user_role");
                switch ($role) {
                    case "admin":
                        header("Location: ?page=admin-dashboard");
                        break;
                    case "etudiant":
                    case "enseignant":
                        header("Location: ?page=catalog");
                        break;
                    default:
                        header("Location: ?page=login");
                        break;
                }
                exit();
            } else {
                showHomePage();
            }
            break;

        // ===== AUTHENTIFICATION =====

        case "login":
            $authController = new AuthController();
            if ($action === "process") {
                $authController->processLogin();
            } else {
                $authController->showLogin();
            }
            break;

        case "logout":
            $authController = new AuthController();
            $authController->logout();
            break;

        // ===== PROFIL UTILISATEUR =====

        case "profile":
            AuthController::requireLogin();
            $authController = new AuthController();

            if ($action === "update") {
                $authController->updateProfile();
            } else {
                $authController->showProfile();
            }
            break;

        case "change-password":
            AuthController::requireLogin();
            $authController = new AuthController();

            if ($action === "process") {
                $authController->processChangePassword();
            } else {
                $authController->showChangePassword();
            }
            break;

        case "forgot-password":
            $authController = new AuthController();
            if ($action === "send-reset-link") {
                $authController->sendPasswordResetLink();
            } else {
                $authController->showForgotPassword();
            }
            break;

        case "reset-password":
            $authController = new AuthController();
            if ($action === "process") {
                $authController->processPasswordReset();
            } else {
                $authController->showPasswordResetForm();
            }
            break;

        // ===== CATALOGUE (Étudiants/Enseignants) =====

        case "catalog":
            AuthController::requireUser();
            $bookController = new BookController();

            switch ($action) {
                case "search":
                    $bookController->search();
                    break;
                case "view":
                    $bookController->viewBook();
                    break;
                case "download":
                    $bookController->downloadPDF();
                    break;
                default:
                    $bookController->showCatalog();
                    break;
            }
            break;

        // ===== DASHBOARD ADMINISTRATEUR =====

        case "admin-dashboard":
            AuthController::requireAdmin();
            $authController = new AuthController();
            showAdminDashboard();
            break;

        // ===== GESTION DES UTILISATEURS (Admin) =====

        case "admin-users":
            AuthController::requireAdmin();
            $authController = new AuthController();

            switch ($action) {
                case "create":
                    handleUserCreation();
                    break;
                case "edit":
                    handleUserEdit();
                    break;
                case "delete":
                    handleUserDeletion();
                    break;
                default:
                    showUserManagement();
                    break;
            }
            break;

        // ===== GESTION DES LIVRES (Admin) =====

        case "admin-books":
            AuthController::requireAdmin();
            $bookController = new BookController();

            switch ($action) {
                case "create":
                    $bookController->createBook();
                    break;
                case "edit":
                    $bookController->editBook();
                    break;
                case "delete":
                    $bookController->deleteBook();
                    break;
                case "add-exemplaire":
                    $bookController->addExemplaire();
                    break;
                case "delete-exemplaire":
                    $bookController->deleteExemplaire();
                    break;
                case "restore-exemplaire":
                    $bookController->restoreExemplaire();
                    break;
                case "manage-exemplaires":
                    $bookController->manageExemplaires();
                    break;
                default:
                    $bookController->showBookManagement();
                    break;
            }
            break;

        // ===== GESTION DES EMPRUNTS (Admin) =====

        case "admin-loans":
            AuthController::requireAdmin();
            $loanController = new LoanController();

            switch ($action) {
                case "validate":
                    $loanController->validateLoan();
                    break;
                case "return":
                    $loanController->validateReturn();
                    break;
                case "extend":
                    $loanController->extendLoan();
                    break;
                case "mark-lost":
                    $loanController->markAsLost();
                    break;
                case "history":
                    $loanController->showLoanHistory();
                    break;
                default:
                    $loanController->showActiveLoans();
                    break;
            }
            break;

        // ===== STATISTIQUES (Admin) =====

        case "admin-stats":
            AuthController::requireAdmin();
            showStatistics();
            break;

        // ===== API ENDPOINTS =====

        case "api":
            handleApiRequest();
            break;

        // ===== PAGES D'ERREUR =====

        case "access-denied":
            $authController = new AuthController();
            $authController->showAccessDenied();
            break;

        case "404":
        case "not-found":
            show404Page();
            break;

        // ===== DEFAULT - PAGE NON TROUVÉE =====

        default:
            show404Page();
            break;
    }
} catch (Exception $e) {
    // Log de l'erreur
    error_log("Router Error: " . $e->getMessage());

    // Affichage d'une page d'erreur générique
    showErrorPage("Une erreur s'est produite. Veuillez réessayer plus tard.");
}

// =====================================================
// FONCTIONS UTILITAIRES
// =====================================================

/**
 * Affiche la page d'accueil
 */
function showHomePage(): void
{
    $data = [
        "title" => "Accueil - Papyrus IUC",
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("home/index", $data);
}

/**
 * Affiche le dashboard administrateur
 */
function showAdminDashboard(): void
{
    $user = Session::getUser();

    // Récupération des statistiques générales
    $bookModel = new Book();
    $loanModel = new Loan();
    $userModel = new User();

    $bookStats = $bookModel->getStats();
    $loanStats = $loanModel->getStats();
    $userStats = $userModel->getStats();

    // Flatten stats for the dashboard view
    $stats = [
        'total_books' => (int)($bookStats['total_livres'] ?? $bookStats['total_livres'] ?? 0),
        'total_users' => (int)($userStats['total_users'] ?? 0),
        'active_loans' => (int)($loanStats['general']['emprunts_actifs'] ?? 0),
        'overdue_loans' => (int)($loanStats['general']['emprunts_en_retard'] ?? 0),
        'lost_books' => (int)($loanStats['general']['lost_books'] ?? $loanStats['general']['lost_books'] ?? 0),
    ];

    // Livres populaires et nouveautés
    $popularBooks = $bookModel->getPopularBooks(5);
    $newBooks = $bookModel->getNewBooks(30, 5);

    // Emprunts en retard
    $overdueLoans = $loanModel->getActiveLoans(["status" => "overdue"], 1, 10);

    // Récupération des 10 dernières activités (logs_activite)
    $recentActivity = db()->fetchAll(
        "SELECT la.*, u.nom as user_name, u.prenom as user_prenom FROM logs_activite la LEFT JOIN users u ON la.user_id = u.id ORDER BY la.created_at DESC LIMIT 10"
    );

    $data = [
        "title" => "Dashboard Administrateur - Papyrus IUC",
        "user" => $user,
        "stats" => $stats,
        "popular_books" => $popularBooks,
        "new_books" => $newBooks,
        "overdue_loans" => $overdueLoans["loans"],
        "recent_activity" => $recentActivity,
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("admin/dashboard", $data);
}

/**
 * Affiche la gestion des utilisateurs
 */
function showUserManagement(): void
{
    $userModel = new User();

    // Filtres de recherche
    $filters = [
        "role" => $_GET["role"] ?? "",
        "search" => $_GET["search"] ?? "",
        "filiere" => $_GET["filiere"] ?? "",
    ];

    $page = (int) ($_GET["p"] ?? 1);
    $result = $userModel->getUsers($filters, $page, 20);

    $data = [
        "title" => "Gestion des Utilisateurs - Papyrus IUC",
        "users" => $result["users"],
        "pagination" => $result["pagination"],
        "filters" => $filters,
        "csrf_token" => Session::getCSRFToken(),
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("admin/users/index", $data);
}

/**
 * Gère la création d'utilisateur
 */
function handleUserCreation(): void
{
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (!Security::validateCSRF($_POST)) {
            Session::error("Token de sécurité invalide.");
            header("Location: ?page=admin-users");
            exit();
        }

        $userModel = new User();
        $result = $userModel->create($_POST);

        if ($result["success"]) {
            Session::success("Utilisateur créé avec succès.");
        } else {
            Session::error($result["error"] ?? "Erreur lors de la création.");
        }

        header("Location: ?page=admin-users");
        exit();
    }

    // Afficher le formulaire
    $data = [
        "title" => "Créer un Utilisateur - Papyrus IUC",
        "csrf_token" => Session::getCSRFToken(),
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("admin/users/create", $data);
}

/**
 * Gère l'édition d'utilisateur
 */
function handleUserEdit(): void
{
    $userId = (int) ($_GET["id"] ?? 0);
    if (!$userId) {
        Session::error("Utilisateur non trouvé.");
        header("Location: ?page=admin-users");
        exit();
    }

    $userModel = new User();

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (!Security::validateCSRF($_POST)) {
            Session::error("Token de sécurité invalide.");
            header(
                "Location: ?page=admin-users&action=edit&id=" .
                    $userId,
            );
            exit();
        }

        $result = $userModel->update($userId, $_POST);

        if ($result["success"]) {
            Session::success("Utilisateur mis à jour avec succès.");
        } else {
            Session::error(
                $result["error"] ?? "Erreur lors de la mise à jour.",
            );
        }

        header("Location: ?page=admin-users");
        exit();
    }

    $user = $userModel->findById($userId);
    if (!$user) {
        Session::error("Utilisateur non trouvé.");
        header("Location: ?page=admin-users");
        exit();
    }

    $data = [
        "title" => "Modifier un Utilisateur - Papyrus IUC",
        "user" => $user,
        "csrf_token" => Session::getCSRFToken(),
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("admin/users/edit", $data);
}

/**
 * Gère la suppression d'utilisateur
 */
function handleUserDeletion(): void
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: ?page=admin-users");
        exit();
    }

    if (!Security::validateCSRF($_POST)) {
        Session::error("Token de sécurité invalide.");
        header("Location: ?page=admin-users");
        exit();
    }

    $userId = (int) ($_POST["user_id"] ?? 0);
    if (!$userId) {
        Session::error("Utilisateur non trouvé.");
        header("Location: ?page=admin-users");
        exit();
    }

    $userModel = new User();
    $result = $userModel->delete($userId);

    if ($result) {
        Session::success("Utilisateur supprimé avec succès.");
    } else {
        Session::error(
            "Impossible de supprimer cet utilisateur (emprunts actifs?).",
        );
    }

    header("Location: ?page=admin-users");
    exit();
}

/**
 * Affiche les statistiques
 */
function showStatistics(): void
{
    $bookModel = new Book();
    $loanModel = new Loan();
    $userModel = new User();
    $authController = new AuthController();

    $data = [
        "title" => "Statistiques - Papyrus IUC",
        "book_stats" => $bookModel->getStats(),
        "loan_stats" => $loanModel->getStats(),
        "user_stats" => $userModel->getStats(),
        "connection_stats" => $authController->getConnectionStats(),
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("admin/stats", $data);
}

/**
 * Gère les requêtes API
 */
function handleApiRequest(): void
{
    header("Content-Type: application/json");

    $endpoint = $_GET["endpoint"] ?? "";
    $method = $_SERVER["REQUEST_METHOD"];

    try {
        switch ($endpoint) {
            case "search":
                if (!Session::isLoggedIn()) {
                    http_response_code(401);
                    echo json_encode(["error" => "Non autorisé"]);
                    exit();
                }

                $query = $_GET["q"] ?? "";
                if (strlen($query) < 2) {
                    echo json_encode(["results" => []]);
                    exit();
                }

                $bookModel = new Book();
                $results = $bookModel->search($query, 10);
                echo json_encode(["results" => $results]);
                break;

            case "user-lookup":
                AuthController::requireAdmin();

                $matricule = $_GET["matricule"] ?? "";
                if (empty($matricule)) {
                    echo json_encode(["error" => "Matricule requis"]);
                    exit();
                }

                $userModel = new User();
                $user = $userModel->findByUUID($matricule);

                if ($user) {
                    echo json_encode([
                        "success" => true,
                        "user" => [
                            "id" => $user["id"],
                            "nom" => $user["nom"],
                            "prenom" => $user["prenom"],
                            "role" => $user["role"],
                            "filiere_departement" =>
                                $user["filiere_departement"],
                        ],
                    ]);
                } else {
                    echo json_encode(["error" => "Utilisateur non trouvé"]);
                }
                break;

            case "exemplaire-info":
                AuthController::requireAdmin();

                $codeBarreExemplaire = $_GET["code_barre"] ?? "";
                if (empty($codeBarreExemplaire)) {
                    echo json_encode(["error" => "Code-barre requis"]);
                    exit();
                }

                $db = Database::getInstance();
                $exemplaire = $db->fetch(
                    "SELECT ex.*, l.titre, l.auteur, l.isbn
                     FROM exemplaires ex
                     JOIN livres l ON ex.livre_id = l.id
                     WHERE ex.code_barre = ?",
                    [$codeBarreExemplaire],
                );

                if ($exemplaire) {
                    echo json_encode([
                        "success" => true,
                        "exemplaire" => $exemplaire,
                    ]);
                } else {
                    echo json_encode(["error" => "Exemplaire non trouvé"]);
                }
                break;

            default:
                http_response_code(404);
                echo json_encode(["error" => "Endpoint non trouvé"]);
                break;
        }
    } catch (Exception $e) {
        error_log("API Error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(["error" => "Erreur serveur"]);
    }

    exit();
}

/**
 * Affiche la page 404
 */
function show404Page(): void
{
    http_response_code(404);

    $data = [
        "title" => "Page Non Trouvée - Papyrus IUC",
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("error/404", $data);
}

/**
 * Affiche une page d'erreur générique
 */
function showErrorPage(string $message): void
{
    http_response_code(500);

    $data = [
        "title" => "Erreur - Papyrus IUC",
        "error_message" => $message,
        "flash_messages" => Session::getFlashMessages(),
    ];

    renderView("error/500", $data);
}

/**
 * Fonction de rendu de vue
 */
function renderView(string $view, array $data = []): void
{
    // Données globales
    $data["current_user"] = Session::getUser();
    $data["is_logged_in"] = Session::isLoggedIn();
    $data["is_admin"] = Session::isAdmin();
    $data["app_name"] = "Papyrus - IUC";
    $data["current_year"] = date("Y");

    // Extraction des variables pour la vue
    extract($data);

    // Buffer de sortie
    ob_start();

    // Inclusion du layout principal
    $viewFile = __DIR__ . "/../views/{$view}.php";

    if (file_exists($viewFile)) {
        include $viewFile;
    } else {
        echo "<div class='error'>Vue non trouvée: {$view}</div>";
    }

    $content = ob_get_clean();

    // Inclusion du layout si c'est une vue complète
    if (!isset($data["no_layout"]) || !$data["no_layout"]) {
        include __DIR__ . "/../views/layouts/main.php";
    } else {
        echo $content;
    }
}

// Nettoyage final
Session::cleanup();
?>
