<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Contrôleur BookController - Gestion du catalogue hybride
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Session.php';
require_once __DIR__ . '/../utils/Security.php';

class BookController
{
    private Book $bookModel;
    private User $userModel;

    public function __construct()
    {
        $this->bookModel = new Book();
        $this->userModel = new User();
        Session::start();
    }

    /**
     * Affiche le catalogue hybride pour étudiants/enseignants
     */
    public function showCatalog(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: ../public/index.php?page=login');
            exit;
        }

        // Filtres de recherche
        $filters = [
            'search' => $_GET['search'] ?? '',
            'category_id' => (int)($_GET['category'] ?? 0) ?: null,
            'type' => $_GET['type'] ?? '' // 'physique', 'numerique'
        ];

        $page = (int)($_GET['p'] ?? 1);
        $limit = 12; // 12 livres par page en grille

        // Récupération du catalogue
        $catalogResult = $this->bookModel->getCatalog($filters, $page, $limit);
        $categories = $this->bookModel->getCategories();

        // Statistiques pour l'utilisateur connecté
        $userStats = [];
        $user = Session::getUser();
        if ($user && in_array($user['role'], ['etudiant', 'enseignant'])) {
            $userCanBorrow = $this->userModel->canBorrow($user['id']);
            $userStats = [
                'can_borrow' => $userCanBorrow['can_borrow'],
                'active_loans' => $userCanBorrow['active_loans_count'],
                'max_loans' => $userCanBorrow['max_loans']
            ];
        }

        $data = [
            'title' => 'Catalogue - Papyrus IUC',
            'books' => $catalogResult['books'],
            'pagination' => $catalogResult['pagination'],
            'categories' => $categories,
            'filters' => $filters,
            'user_stats' => $userStats,
            'user' => $user,
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('catalog/index', $data);
    }

    /**
     * Affiche les détails d'un livre
     */
    public function viewBook(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: ../public/index.php?page=login');
            exit;
        }

        $bookId = (int)($_GET['id'] ?? 0);
        if (!$bookId) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=catalog');
            exit;
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=catalog');
            exit;
        }

        // Récupérer les exemplaires si c'est un livre physique
        $exemplaires = [];
        if ($book['type_ressource'] === 'physique') {
            // Show deleted exemplaires as well to allow restore
            $exemplaires = $this->bookModel->getExemplaires($bookId, true);
        }

        $data = [
            'title' => $book['titre'] . ' - Papyrus IUC',
            'book' => $book,
            'exemplaires' => $exemplaires,
            'user' => Session::getUser(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $data['statut_mappings'] = $this->bookModel->getStatutMappings();
        $data['etat_mappings'] = $this->bookModel->getEtatMappings();

        $this->renderView('catalog/view', $data);
    }

    /**
     * Recherche AJAX dans le catalogue
     */
    public function search(): void
    {
        header('Content-Type: application/json');

        if (!Session::isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Non autorisé']);
            exit;
        }

        $query = $_GET['q'] ?? '';
        if (strlen($query) < 2) {
            echo json_encode(['results' => []]);
            exit;
        }

        try {
            $results = $this->bookModel->search($query, 10);

            // Formater les résultats pour l'affichage
            $formattedResults = array_map(function($book) {
                return [
                    'id' => $book['id'],
                    'titre' => $book['titre'],
                    'auteur' => $book['auteur'],
                    'categorie' => $book['categorie'],
                    'type_ressource' => $book['type_ressource'],
                    'exemplaires_disponibles' => $book['exemplaires_disponibles'],
                    'image_couverture' => $book['image_couverture']
                ];
            }, $results);

            echo json_encode(['results' => $formattedResults]);

        } catch (Exception $e) {
            error_log("BookController Search Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erreur de recherche']);
        }

        exit;
    }

    /**
     * Télécharge un PDF (rapports de stage/mémoires)
     */
    public function downloadPDF(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: ../public/index.php?page=login');
            exit;
        }

        $bookId = (int)($_GET['id'] ?? 0);
        if (!$bookId) {
            Session::error('Document non trouvé.');
            header('Location: ../public/index.php?page=catalog');
            exit;
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book || $book['type_ressource'] !== 'numerique' || empty($book['fichier_pdf'])) {
            Session::error('Document non disponible en téléchargement.');
            header('Location: ../public/index.php?page=catalog&action=view&id=' . $bookId);
            exit;
        }

        $filepath = __DIR__ . '/../public/uploads/' . $book['fichier_pdf'];

        if (!file_exists($filepath) || !is_readable($filepath)) {
            Session::error('Fichier non trouvé sur le serveur.');
            header('Location: ../public/index.php?page=catalog&action=view&id=' . $bookId);
            exit;
        }

        // Log du téléchargement
        $this->logBookActivity($bookId, 'PDF_DOWNLOADED', 'PDF téléchargé: ' . $book['titre']);

        // Headers pour téléchargement
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($book['fichier_pdf']) . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: private');

        readfile($filepath);
        exit;
    }

    // ===== FONCTIONS ADMIN =====

    /**
     * Affiche la gestion des livres (admin)
     */
    public function showBookManagement(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        $filters = [
            'search' => $_GET['search'] ?? '',
            'category_id' => (int)($_GET['category'] ?? 0) ?: null,
            'type' => $_GET['type'] ?? ''
        ];

        $page = (int)($_GET['p'] ?? 1);
        $catalogResult = $this->bookModel->getCatalog($filters, $page, 20);
        $categories = $this->bookModel->getCategories();

        $data = [
            'title' => 'Gestion des Livres - Papyrus IUC',
            'books' => $catalogResult['books'],
            'pagination' => $catalogResult['pagination'],
            'categories' => $categories,
            'filters' => $filters,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/books/index', $data);
    }

    /**
     * Crée un nouveau livre
     */
    public function createBook(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCSRF($_POST)) {
                Session::error('Token de sécurité invalide.');
                header('Location: ../public/index.php?page=admin-books&action=create');
                exit;
            }

            // Gestion de l'upload d'image de couverture
            $imageCouverture = 'default-book.jpg';
            if (isset($_FILES['image_couverture']) && $_FILES['image_couverture']['error'] === 0) {
                $uploadResult = $this->handleImageUpload($_FILES['image_couverture']);
                if ($uploadResult['success']) {
                    $imageCouverture = $uploadResult['filename'];
                }
            }

            // Gestion de l'upload de PDF
            $fichierPDF = null;
            if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] === 0) {
                $uploadResult = $this->handlePDFUpload($_FILES['fichier_pdf']);
                if ($uploadResult['success']) {
                    $fichierPDF = $uploadResult['filename'];
                }
            }

            $bookData = $_POST;
            $bookData['image_couverture'] = $imageCouverture;
            $bookData['fichier_pdf'] = $fichierPDF;

            $result = $this->bookModel->create($bookData);

            if ($result['success']) {
                Session::success('Livre créé avec succès.');
                header('Location: ../public/index.php?page=admin-books');
            } else {
                Session::error($result['error'] ?? 'Erreur lors de la création.');
                header('Location: ../public/index.php?page=admin-books&action=create');
            }
            exit;
        }

        $categories = $this->bookModel->getCategories();

        $data = [
            'title' => 'Créer un Livre - Papyrus IUC',
            'categories' => $categories,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/books/create', $data);
    }

    /**
     * Modifie un livre existant
     */
    public function editBook(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        $bookId = (int)($_GET['id'] ?? 0);
        if (!$bookId) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCSRF($_POST)) {
                Session::error('Token de sécurité invalide.');
                header('Location: ../public/index.php?page=admin-books&action=edit&id=' . $bookId);
                exit;
            }

            $bookData = $_POST;

            // Gestion de l'upload d'image
            if (isset($_FILES['image_couverture']) && $_FILES['image_couverture']['error'] === 0) {
                $uploadResult = $this->handleImageUpload($_FILES['image_couverture']);
                if ($uploadResult['success']) {
                    $bookData['image_couverture'] = $uploadResult['filename'];
                }
            }

            // Gestion de l'upload PDF
            if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] === 0) {
                $uploadResult = $this->handlePDFUpload($_FILES['fichier_pdf']);
                if ($uploadResult['success']) {
                    $bookData['fichier_pdf'] = $uploadResult['filename'];
                }
            }

            $result = $this->bookModel->update($bookId, $bookData);

            if ($result['success']) {
                Session::success('Livre mis à jour avec succès.');
                header('Location: ../public/index.php?page=admin-books');
            } else {
                Session::error($result['error'] ?? 'Erreur lors de la mise à jour.');
                header('Location: ../public/index.php?page=admin-books&action=edit&id=' . $bookId);
            }
            exit;
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $categories = $this->bookModel->getCategories();

        $data = [
            'title' => 'Modifier un Livre - Papyrus IUC',
            'book' => $book,
            'categories' => $categories,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $this->renderView('admin/books/edit', $data);
    }

    /**
     * Supprime un livre
     */
    public function deleteBook(): void
    {
        if (!Session::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        if (!Security::validateCSRF($_POST)) {
            Session::error('Token de sécurité invalide.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $bookId = (int)($_POST['book_id'] ?? 0);
        if (!$bookId) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $result = $this->bookModel->delete($bookId);

        if ($result['success']) {
            Session::success('Livre supprimé avec succès.');
        } else {
            Session::error($result['error']);
        }

        header('Location: ../public/index.php?page=admin-books');
        exit;
    }

    /**
     * Ajoute un exemplaire physique à un livre
     */
    public function addExemplaire(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        $bookId = (int)($_GET['book_id'] ?? 0);
        if (!$bookId) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCSRF($_POST)) {
                Session::error('Token de sécurité invalide.');
                header('Location: ../public/index.php?page=admin-books&action=add-exemplaire&book_id=' . $bookId);
                exit;
            }

            $result = $this->bookModel->addExemplaire($bookId, $_POST);

            if ($result['success']) {
                Session::success('Exemplaire ajouté avec succès.');
                header('Location: ../public/index.php?page=admin-books&action=manage-exemplaires&book_id=' . $bookId);
            } else {
                Session::error($result['error']);
                header('Location: ../public/index.php?page=admin-books&action=add-exemplaire&book_id=' . $bookId);
            }
            exit;
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $data = [
            'title' => 'Ajouter un Exemplaire - Papyrus IUC',
            'book' => $book,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        $data['etat_mappings'] = $this->bookModel->getEtatMappings();
        $data['statut_mappings'] = $this->bookModel->getStatutMappings();

        $this->renderView('admin/books/add_exemplaire', $data);
    }

    /**
     * Gère les exemplaires d'un livre
     */
    public function manageExemplaires(): void
    {
        if (!Session::isAdmin()) {
            header('Location: ../public/index.php?page=access-denied');
            exit;
        }

        $bookId = (int)($_GET['book_id'] ?? 0);
        if (!$bookId) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $book = $this->bookModel->findById($bookId);
        if (!$book) {
            Session::error('Livre non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $exemplaires = $this->bookModel->getExemplaires($bookId, true); // include deleted for admins

        $data = [
            'title' => 'Gestion des Exemplaires - Papyrus IUC',
            'book' => $book,
            'exemplaires' => $exemplaires,
            'csrf_token' => Session::getCSRFToken(),
            'flash_messages' => Session::getFlashMessages()
        ];

        // Passer les mappings pour les labels et classes d'etat/statut
        $mappings = $this->bookModel->getEtatMappings();
        $data['etat_mappings'] = $mappings;
        $data['statut_mappings'] = $this->bookModel->getStatutMappings();

        $this->renderView('admin/books/manage_exemplaires', $data);
    }

    /**
     * Supprime un exemplaire (admin uniquement)
     */
    public function deleteExemplaire(): void
    {
        if (!Session::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        if (!Security::validateCSRF($_POST)) {
            Session::error('Token de sécurité invalide.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $exemplaireId = (int)($_POST['exemplaire_id'] ?? 0);
        $bookIdFromRequest = (int)($_POST['book_id'] ?? $_GET['book_id'] ?? 0);

        if (!$exemplaireId) {
            Session::error('Exemplaire non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $exemplaire = $this->bookModel->findExemplaireById($exemplaireId, true);
        if (!$exemplaire) {
            Session::error('Exemplaire non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        // Vérifier que l'exemplaire appartient au livre ciblé si fourni
        if ($bookIdFromRequest && (int)$exemplaire['livre_id'] !== $bookIdFromRequest) {
            Session::error('Mauvaise correspondance du livre pour cet exemplaire.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $result = $this->bookModel->deleteExemplaire($exemplaireId);

        if ($result['success']) {
            Session::success('Exemplaire supprimé avec succès.');
        } else {
            Session::error($result['error'] ?? 'Erreur lors de la suppression.');
        }

        // Redirection vers la gestion des exemplaires du livre si possible
        $redirectBookId = $bookIdFromRequest ?: $exemplaire['livre_id'];
        header('Location: ../public/index.php?page=admin-books&action=manage-exemplaires&book_id=' . $redirectBookId);
        exit;
    }

    

    /**
     * Restore a soft-deleted exemplaire (admin)
     */
    public function restoreExemplaire(): void
    {
        if (!Session::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        if (!Security::validateCSRF($_POST)) {
            Session::error('Token de sécurité invalide.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $exemplaireId = (int)($_POST['exemplaire_id'] ?? 0);
        $bookIdFromRequest = (int)($_POST['book_id'] ?? $_GET['book_id'] ?? 0);

        if (!$exemplaireId) {
            Session::error('Exemplaire non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $exemplaire = $this->bookModel->findExemplaireById($exemplaireId, true);
        if (!$exemplaire) {
            Session::error('Exemplaire non trouvé.');
            header('Location: ../public/index.php?page=admin-books');
            exit;
        }

        $result = $this->bookModel->restoreExemplaire($exemplaireId);

        if ($result['success']) {
            Session::success('Exemplaire restauré avec succès.');
        } else {
            Session::error($result['error'] ?? 'Erreur lors de la restauration.');
        }

        $redirectBookId = $bookIdFromRequest ?: $exemplaire['livre_id'];
        header('Location: ../public/index.php?page=admin-books&action=manage-exemplaires&book_id=' . $redirectBookId);
        exit;
    }

    /**
     * Gère l'upload d'image de couverture
     */
    private function handleImageUpload(array $file): array
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'error' => 'Type de fichier non autorisé'];
        }

        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'Fichier trop volumineux (max 2MB)'];
        }

        $uploadDir = __DIR__ . '/../public/assets/img/books/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'book_' . uniqid() . '.' . $extension;
        $uploadPath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['success' => true, 'filename' => 'books/' . $filename];
        }

        return ['success' => false, 'error' => 'Erreur lors de l\'upload'];
    }

    /**
     * Gère l'upload de fichier PDF
     */
    private function handlePDFUpload(array $file): array
    {
        if ($file['type'] !== 'application/pdf') {
            return ['success' => false, 'error' => 'Seuls les fichiers PDF sont autorisés'];
        }

        $maxSize = 50 * 1024 * 1024; // 50MB
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'Fichier trop volumineux (max 50MB)'];
        }

        $uploadDir = __DIR__ . '/../public/uploads/rapports/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = 'rapport_' . uniqid() . '.pdf';
        $uploadPath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['success' => true, 'filename' => 'rapports/' . $filename];
        }

        return ['success' => false, 'error' => 'Erreur lors de l\'upload'];
    }

    /**
     * Log une activité livre
     */
    private function logBookActivity(int $bookId, string $action, string $details = ''): void
    {
        try {
            $db = Database::getInstance();
            $sql = "INSERT INTO logs_activite (user_id, action, table_concernee, enregistrement_id, details, ip_address, user_agent)
                   VALUES (?, ?, 'livres', ?, ?, ?, ?)";

            $db->insert($sql, [
                Session::get('user_id'),
                $action,
                $bookId,
                json_encode(['details' => $details]),
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("BookController Log Error: " . $e->getMessage());
        }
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
