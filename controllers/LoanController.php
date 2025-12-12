<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Contrôleur LoanController - Gestion des emprunts de livres
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

require_once __DIR__ . '/../models/Loan.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../utils/Session.php';
require_once __DIR__ . '/../utils/Security.php';

class LoanController
{
    private Loan $loanModel;
    private User $userModel;
    private Book $bookModel;

    public function __construct()
    {
        $this->loanModel = new Loan();
        $this->userModel = new User();
        $this->bookModel = new Book();
        Session::start();
    }

    /**
     * Affiche la liste des emprunts actifs (admin)
     */
    public function showActiveLoans(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        // Filtres de recherche
        $filters = [
            'user_search' => $_GET['user_search'] ?? '',
            'book_search' => $_GET['book_search'] ?? '',
            'status' => $_GET['status'] ?? '' // 'overdue', 'due_soon', 'normal'
        ];

        $page = (int)($_GET['p'] ?? 1);
        $loansResult = $this->loanModel->getActiveLoans($filters, $page, 20);

        $data = [
            'title' => 'Emprunts Actifs - Papyrus IUC',
            'loans' => $loansResult['loans'],
            'pagination' => $loansResult['pagination'],
            'filters' => $filters,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/loans/active', $data);
    }

    /**
     * Validation d'un nouvel emprunt (admin saisit matricule + code-barre)
     */
    public function validateLoan(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCSRF($_POST)) {
                Session::error('Token de sécurité invalide.');
                header('Location: ../public/index.php?page=admin-loans&action=validate');
                exit;
            }

            $validation = Security::validateFormData($_POST, [
                'matricule' => ['required', 'uuid'],
                'code_barre_exemplaire' => ['required', 'barcode']
            ]);

            if (!$validation['valid']) {
                $errors = [];
                foreach ($validation['errors'] as $field => $fieldErrors) {
                    $errors = array_merge($errors, $fieldErrors);
                }
                Session::error('Données invalides: ' . implode(', ', $errors));
                header('Location: ../public/index.php?page=admin-loans&action=validate');
                exit;
            }

            $cleanData = $validation['data'];
            $adminId = Session::get('user_id');

            $result = $this->loanModel->validateLoan(
                $cleanData['matricule'],
                $cleanData['code_barre_exemplaire'],
                $adminId
            );

            if ($result['success']) {
                $message = "Emprunt validé pour {$result['user']['nom']} {$result['user']['prenom']} - " .
                          "Livre: {$result['livre']['titre']} - " .
                          "À retourner le: {$result['date_retour_prevue']}";
                Session::success($message);

                // Rediriger vers la liste des emprunts actifs
                header('Location: ../public/index.php?page=admin-loans');
            } else {
                Session::error($result['error']);
                header('Location: ../public/index.php?page=admin-loans&action=validate');
            }
            exit;
        }

        // Affichage du formulaire de validation
        $data = [
            'title' => 'Valider un Emprunt - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/loans/validate', $data);
    }

    /**
     * Validation d'un retour de livre (admin scanne le code-barre)
     */
    public function validateReturn(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCSRF($_POST)) {
                Session::error('Token de sécurité invalide.');
                header('Location: ../public/index.php?page=admin-loans&action=return');
                exit;
            }

            $validation = Security::validateFormData($_POST, [
                'code_barre_exemplaire' => ['required', 'barcode']
            ]);

            if (!$validation['valid']) {
                Session::error('Code-barre invalide.');
                header('Location: ../public/index.php?page=admin-loans&action=return');
                exit;
            }

            $cleanData = $validation['data'];
            $adminId = Session::get('user_id');

            $result = $this->loanModel->validateReturn(
                $cleanData['code_barre_exemplaire'],
                $adminId
            );

            if ($result['success']) {
                $message = "Retour validé pour {$result['user']['nom']} {$result['user']['prenom']} - " .
                          "Livre: {$result['livre']['titre']}";

                if ($result['en_retard']) {
                    $message .= " - ATTENTION: Retard de {$result['jours_retard']} jour(s)";
                    Session::warning($message);
                } else {
                    Session::success($message);
                }

                header('Location: ../public/index.php?page=admin-loans');
            } else {
                Session::error($result['error']);
                header('Location: ../public/index.php?page=admin-loans&action=return');
            }
            exit;
        }

        // Affichage du formulaire de retour
        $data = [
            'title' => 'Valider un Retour - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/loans/return', $data);
    }

    /**
     * Prolonge un emprunt (+7 jours, max 1 fois)
     */
    public function extendLoan(): void
    {
        if (!Session::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../public/index.php?page=admin-loans');
            exit;
        }

        if (!Security::validateCSRF($_POST)) {
            Session::error('Token de sécurité invalide.');
            header('Location: ../public/index.php?page=admin-loans');
            exit;
        }

        $loanId = (int)($_POST['loan_id'] ?? 0);
        if (!$loanId) {
            Session::error('Emprunt non trouvé.');
            header('Location: ../public/index.php?page=admin-loans');
            exit;
        }

        $adminId = Session::get('user_id');
        $result = $this->loanModel->extendLoan($loanId, $adminId);

        if ($result['success']) {
            Session::success("Emprunt prolongé jusqu'au {$result['new_return_date']}.");
        } else {
            Session::error($result['error']);
        }

        header('Location: ../public/index.php?page=admin-loans');
        exit;
    }

    /**
     * Marque un livre comme perdu
     */
    public function markAsLost(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCSRF($_POST)) {
                Session::error('Token de sécurité invalide.');
                header('Location: ../public/index.php?page=admin-loans&action=mark-lost');
                exit;
            }

            $validation = Security::validateFormData($_POST, [
                'code_barre_exemplaire' => ['required', 'barcode'],
                'notes' => ['max_length' => 500]
            ]);

            if (!$validation['valid']) {
                Session::error('Données invalides.');
                header('Location: ../public/index.php?page=admin-loans&action=mark-lost');
                exit;
            }

            $cleanData = $validation['data'];
            $adminId = Session::get('user_id');

            $result = $this->loanModel->markAsLost(
                $cleanData['code_barre_exemplaire'],
                $adminId,
                $cleanData['notes'] ?? ''
            );

            if ($result['success']) {
                Session::success('Livre marqué comme perdu.');
                header('Location: ../public/index.php?page=admin-loans');
            } else {
                Session::error($result['error']);
                header('Location: ../public/index.php?page=admin-loans&action=mark-lost');
            }
            exit;
        }

        // Affichage du formulaire
        $data = [
            'title' => 'Marquer comme Perdu - Papyrus IUC',
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/loans/mark_lost', $data);
    }

    /**
     * Affiche l'historique complet des emprunts
     */
    public function showLoanHistory(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        // Filtres de recherche pour l'historique
        $filters = [
            'user_search' => $_GET['user_search'] ?? '',
            'book_search' => $_GET['book_search'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
            'status' => $_GET['status'] ?? '' // 'returned', 'overdue_returned', 'lost'
        ];

        $page = (int)($_GET['p'] ?? 1);

        // Construire la requête pour l'historique
        $conditions = [];
        $params = [];

        if (!empty($filters['user_search'])) {
            $search = '%' . $filters['user_search'] . '%';
            $conditions[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR u.uuid LIKE ?)";
            $params = array_merge($params, [$search, $search, $search]);
        }

        if (!empty($filters['book_search'])) {
            $search = '%' . $filters['book_search'] . '%';
            $conditions[] = "(l.titre LIKE ? OR l.auteur LIKE ?)";
            $params = array_merge($params, [$search, $search]);
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "DATE(e.date_emprunt) >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "DATE(e.date_emprunt) <= ?";
            $params[] = $filters['date_to'];
        }

        if (!empty($filters['status'])) {
            switch ($filters['status']) {
                case 'returned':
                    $conditions[] = "e.date_retour_reel IS NOT NULL AND e.date_retour_reel <= e.date_retour_prevue";
                    break;
                case 'overdue_returned':
                    $conditions[] = "e.date_retour_reel IS NOT NULL AND e.date_retour_reel > e.date_retour_prevue";
                    break;
                case 'lost':
                    $conditions[] = "ex.statut = 'perdu'";
                    break;
            }
        }

        $whereClause = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $db = Database::getInstance();

        // Requête principale pour l'historique
        $sql = "SELECT
                   e.id,
                   e.date_emprunt,
                   e.date_retour_prevue,
                   e.date_retour_reel,
                   e.notes,
                   u.uuid,
                   u.nom,
                   u.prenom,
                   u.role,
                   l.titre,
                   l.auteur,
                   ex.code_barre,
                   ex.statut as exemplaire_statut,
                   CASE
                       WHEN ex.statut = 'perdu' THEN 'Perdu'
                       WHEN e.date_retour_reel IS NULL THEN 'En cours'
                       WHEN e.date_retour_reel <= e.date_retour_prevue THEN 'Rendu à temps'
                       ELSE 'Rendu en retard'
                   END as statut_emprunt,
                   CASE
                       WHEN e.date_retour_reel IS NOT NULL AND e.date_retour_reel > e.date_retour_prevue
                       THEN DATEDIFF(e.date_retour_reel, e.date_retour_prevue)
                       WHEN e.date_retour_reel IS NULL AND CURDATE() > e.date_retour_prevue
                       THEN DATEDIFF(CURDATE(), e.date_retour_prevue)
                       ELSE 0
                   END as jours_retard
               FROM emprunts e
               JOIN users u ON e.user_id = u.id
               JOIN exemplaires ex ON e.exemplaire_id = ex.id
               JOIN livres l ON ex.livre_id = l.id
               $whereClause
               ORDER BY e.date_emprunt DESC
               LIMIT ? OFFSET ?";

        $limit = 25;
        $offset = ($page - 1) * $limit;
        $params[] = $limit;
        $params[] = $offset;

        $loans = $db->fetchAll($sql, $params);

        // Compte total pour pagination
        $countSql = "SELECT COUNT(*) as total
                    FROM emprunts e
                    JOIN users u ON e.user_id = u.id
                    JOIN exemplaires ex ON e.exemplaire_id = ex.id
                    JOIN livres l ON ex.livre_id = l.id
                    $whereClause";
        $countParams = array_slice($params, 0, -2);
        $total = $db->fetch($countSql, $countParams)['total'];

        $data = [
            'title' => 'Historique des Emprunts - Papyrus IUC',
            'loans' => $loans,
            'filters' => $filters,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => $total,
                'items_per_page' => $limit
            ],
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/loans/history', $data);
    }

    /**
     * Envoie des rappels automatiques pour les emprunts en retard
     */
    public function sendReminders(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        try {
            $result = $this->loanModel->sendReminders();

            $message = "Rappels envoyés: {$result['overdue_reminders']} retards, " .
                      "{$result['due_soon_reminders']} bientôt dus. " .
                      "Total: {$result['total_reminders']} rappels.";

            if ($result['total_reminders'] > 0) {
                Session::success($message);
            } else {
                Session::info('Aucun rappel à envoyer.');
            }

        } catch (Exception $e) {
            error_log("LoanController SendReminders Error: " . $e->getMessage());
            Session::error('Erreur lors de l\'envoi des rappels.');
        }

        header('Location: ../public/index.php?page=admin-loans');
        exit;
    }

    /**
     * API: Recherche d'utilisateur par matricule (pour validation emprunt)
     */
    public function apiUserLookup(): void
    {
        header('Content-Type: application/json');

        if (!Session::isAdmin()) {
            http_response_code(401);
            echo json_encode(['error' => 'Non autorisé']);
            exit;
        }

        $matricule = $_GET['matricule'] ?? '';
        if (empty($matricule)) {
            echo json_encode(['error' => 'Matricule requis']);
            exit;
        }

        try {
            $user = $this->userModel->findByUUID($matricule);

            if ($user && in_array($user['role'], ['etudiant', 'enseignant'])) {
                // Vérifier si l'utilisateur peut emprunter
                $canBorrow = $this->userModel->canBorrow($user['id']);
                $overdueInfo = $this->loanModel->hasOverdueLoans($user['id']);

                echo json_encode([
                    'success' => true,
                    'user' => [
                        'id' => $user['id'],
                        'nom' => $user['nom'],
                        'prenom' => $user['prenom'],
                        'role' => $user['role'],
                        'filiere_departement' => $user['filiere_departement']
                    ],
                    'can_borrow' => $canBorrow['can_borrow'],
                    'active_loans' => $canBorrow['active_loans_count'],
                    'max_loans' => $canBorrow['max_loans'],
                    'has_overdue' => $overdueInfo['has_overdue'],
                    'overdue_count' => $overdueInfo['overdue_count']
                ]);
            } else {
                echo json_encode(['error' => 'Utilisateur non trouvé ou non autorisé à emprunter']);
            }

        } catch (Exception $e) {
            error_log("LoanController UserLookup Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur']);
        }

        exit;
    }

    /**
     * API: Information sur un exemplaire par code-barre
     */
    public function apiExemplaireInfo(): void
    {
        header('Content-Type: application/json');

        if (!Session::isAdmin()) {
            http_response_code(401);
            echo json_encode(['error' => 'Non autorisé']);
            exit;
        }

        $codeBarreExemplaire = $_GET['code_barre'] ?? '';
        if (empty($codeBarreExemplaire)) {
            echo json_encode(['error' => 'Code-barre requis']);
            exit;
        }

        try {
            $db = Database::getInstance();

            // Informations de l'exemplaire et du livre
            $exemplaire = $db->fetch(
                "SELECT ex.*, l.titre, l.auteur, l.isbn, c.nom as categorie
                 FROM exemplaires ex
                 JOIN livres l ON ex.livre_id = l.id
                 JOIN categories c ON l.category_id = c.id
                 WHERE ex.code_barre = ?",
                [$codeBarreExemplaire]
            );

            if (!$exemplaire) {
                echo json_encode(['error' => 'Exemplaire non trouvé']);
                exit;
            }

            // Vérifier s'il y a un emprunt actif
            $activeLoanaRFWERF = $db->fetch(
                "SELECT e.id, e.date_emprunt, e.date_retour_prevue,
                        u.uuid, u.nom, u.prenom
                 FROM emprunts e
                 JOIN users u ON e.user_id = u.id
                 WHERE e.exemplaire_id = ? AND e.date_retour_reel IS NULL
                 LIMIT 1",
                [$exemplaire['id']]
            );

            // Normaliser les valeurs pour l'API afin que le client reçoive des valeurs canoniques
            $exemplaire['statut'] = $this->bookModel->normalizeStatut($exemplaire['statut'] ?? '');
            $exemplaire['etat'] = $this->bookModel->normalizeEtat($exemplaire['etat'] ?? '');

            $response = [
                'success' => true,
                'exemplaire' => [
                    'id' => $exemplaire['id'],
                    'code_barre' => $exemplaire['code_barre'],
                    'etat' => $exemplaire['etat'],
                    'statut' => $exemplaire['statut'],
                    'localisation' => $exemplaire['localisation']
                ],
                'livre' => [
                    'titre' => $exemplaire['titre'],
                    'auteur' => $exemplaire['auteur'],
                    'isbn' => $exemplaire['isbn'],
                    'categorie' => $exemplaire['categorie']
                ],
                'emprunt_actif' => null
            ];

            if ($activeLoanaRFWERF) {
                $response['emprunt_actif'] = [
                    'id' => $activeLoanaRFWERF['id'],
                    'emprunteur' => $activeLoanaRFWERF['nom'] . ' ' . $activeLoanaRFWERF['prenom'],
                    'matricule' => $activeLoanaRFWERF['uuid'],
                    'date_emprunt' => $activeLoanaRFWERF['date_emprunt'],
                    'date_retour_prevue' => $activeLoanaRFWERF['date_retour_prevue'],
                    'en_retard' => date('Y-m-d') > $activeLoanaRFWERF['date_retour_prevue']
                ];
            }

            echo json_encode($response);

        } catch (Exception $e) {
            error_log("LoanController ExemplaireInfo Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erreur serveur']);
        }

        exit;
    }

    /**
     * Rend une vue avec les données
     */
    private function renderView(string $view, array $data = []): void
    {
        $data['current_user'] = Session::getUser();
        $data['is_logged_in'] = Session::isLoggedIn();
        $data['is_admin'] = Session::isAdmin();
        $data['app_name'] = 'Papyrus - IUC';
        $data['current_year'] = date('Y');

        extract($data);
        ob_start();

        $viewFile = __DIR__ . "/../views/{$view}.php";
        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            echo "<div class='error'>Vue non trouvée: {$view}</div>";
        }

        $content = ob_get_clean();

        if (!isset($data['no_layout']) || !$data['no_layout']) {
            include __DIR__ . '/../views/layouts/main.php';
        } else {
            echo $content;
        }
    }
}
