<?php
/** Fonctions utilitaires réutilisables */

function e($str)
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// Fonctions utiles pour gérer les livres
function format_date($date)
{
    if (empty($date)) return '';
    return date('d/m/Y', strtotime($date));
}

/**
 * Récupère une page de livres depuis la base de données.
 * @param int $limit
 * @param int $offset
 * @param string|null $search
 * @param string $order
 * @return array
 */
function getBooks($limit = 10, $offset = 0, $search = null, $order = 'titre')
{
    $pdo = getPDO();
    $params = [];
    $sql = "SELECT * FROM livres";
    if ($search !== null && $search !== '') {
        $sql .= " WHERE titre LIKE :s OR auteur LIKE :s OR categorie LIKE :s";
        $params[':s'] = '%' . $search . '%';
    }

    // whitelist des colonnes autorisées pour ORDER BY
    $allowed = ['titre', 'annee_publication', 'auteur'];
    $orderBy = in_array($order, $allowed) ? $order : 'titre';
    $sql .= " ORDER BY " . $orderBy . " ASC LIMIT :lim OFFSET :off";

    $stmt = $pdo->prepare($sql);
    if (isset($params[':s'])) {
        $stmt->bindValue(':s', $params[':s'], PDO::PARAM_STR);
    }
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Compte le nombre total de livres (optionnellement filtrés par recherche).
 */
function countBooks($search = null)
{
    $pdo = getPDO();
    if ($search !== null && $search !== '') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM livres WHERE titre LIKE :s OR auteur LIKE :s OR categorie LIKE :s");
        $s = '%' . $search . '%';
        $stmt->execute([':s' => $s]);
        return (int)$stmt->fetchColumn();
    }
    return (int)$pdo->query('SELECT COUNT(*) FROM livres')->fetchColumn();
}

/** Récupère un livre par son id */
function getBookById($id)
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM livres WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);
    return $stmt->fetch() ?: null;
}

/** Récupère l'emprunt actif pour un livre (rendu = 0). Si $userId fourni, filtre sur l'utilisateur. */
function getActiveEmpruntByBook($bookId, $userId = null)
{
    $pdo = getPDO();
    $sql = 'SELECT * FROM emprunts WHERE id_livre = :bid AND rendu = 0';
    $params = [':bid' => (int)$bookId];
    if ($userId !== null) {
        $sql .= ' AND id_utilisateur = :uid';
        $params[':uid'] = (int)$userId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

/** Effectue l'emprunt d'un livre pour un utilisateur. Retourne true si ok, lève une Exception sinon. */
function borrowBook($bookId, $userId)
{
    $pdo = getPDO();
    // Vérifier disponibilité
    $book = getBookById($bookId);
    if (!$book) {
        throw new Exception('Livre introuvable');
    }
    if (!$book['disponible']) {
        throw new Exception('Livre déjà emprunté');
    }

    try {
        $pdo->beginTransaction();
        // Insérer emprunt
        $stmt = $pdo->prepare('INSERT INTO emprunts (id_livre, id_utilisateur, date_emprunt, rendu) VALUES (:bid, :uid, :d, 0)');
        $stmt->execute([
            ':bid' => (int)$bookId,
            ':uid' => (int)$userId,
            ':d' => date('Y-m-d'),
        ]);
        // Marquer livre non disponible
        $u = $pdo->prepare('UPDATE livres SET disponible = 0 WHERE id = :id');
        $u->execute([':id' => (int)$bookId]);
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Retourne un livre (par id de livre). Si $userId fourni, force le contrôle sur l'utilisateur (sinon admin peut retourner). */
function returnBookByBookId($bookId, $userId = null)
{
    $pdo = getPDO();
    // Trouver emprunt actif
    $sql = 'SELECT * FROM emprunts WHERE id_livre = :bid AND rendu = 0';
    $params = [':bid' => (int)$bookId];
    if ($userId !== null) {
        $sql .= ' AND id_utilisateur = :uid';
        $params[':uid'] = (int)$userId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $empr = $stmt->fetch();
    if (!$empr) {
        throw new Exception('Aucun emprunt actif trouvé pour ce livre');
    }

    try {
        $pdo->beginTransaction();
        // Mettre à jour l'emprunt
        $u1 = $pdo->prepare('UPDATE emprunts SET rendu = 1, date_retour = :d WHERE id = :id');
        $u1->execute([':d' => date('Y-m-d'), ':id' => (int)$empr['id']]);
        // Marquer livre disponible
        $u2 = $pdo->prepare('UPDATE livres SET disponible = 1 WHERE id = :id');
        $u2->execute([':id' => (int)$bookId]);
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Vérifie que l'utilisateur connecté est admin.
 * Si non, définit un message flash et redirige vers la page de connexion.
 * @param string $redirectTo chemin relatif vers la page de connexion (par ex. '../connexion.php' depuis /admin)
 */
function requireAdmin($redirectTo = 'connexion.php')
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['flash_error'] = 'Accès réservé aux administrateurs.';
        redirect($redirectTo);
    }
}

/** Nettoie un nom de fichier et le rend safe pour le filesystem */
function sanitize_filename($filename)
{
    // retirer caractères indésirables
    $f = preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename);
    // limiter la longueur
    return substr($f, 0, 200);
}

// --- CSRF helpers ---
/** Retourne (et crée si besoin) un token CSRF stocké en session */
function generateCsrfToken()
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/** Renvoie le champ input caché HTML pour intégrer le token dans un formulaire */
function csrfInput()
{
    $t = generateCsrfToken();
    return '<input type="hidden" name="_csrf" value="' . e($t) . '">';
}

/** Vérifie un token CSRF POSTé */
function verifyCsrfToken($token)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($token) || empty($_SESSION['_csrf_token'])) return false;
    return hash_equals($_SESSION['_csrf_token'], $token);
}

// --- Upload validation ---
/** Valide un fichier uploadé image et retourne un nom de fichier safe, ou lance Exception */
function validateUploadedImage(array $file)
{
    if (empty($file) || !isset($file['tmp_name'])) {
        throw new Exception('Fichier invalide.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur upload (code ' . $file['error'] . ').');
    }

    // taille max 2MB
    $max = 2 * 1024 * 1024;
    if ($file['size'] > $max) {
        throw new Exception('Fichier trop volumineux (max 2MB).');
    }

    // vérifier le type MIME réel
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new Exception('Type de fichier non autorisé.');
    }

    // Générer un nom de fichier safe unique
    $ext = $allowed[$mime];
    $base = pathinfo($file['name'], PATHINFO_FILENAME);
    $safeBase = sanitize_filename($base);
    $uniq = bin2hex(random_bytes(6));
    $filename = $safeBase . '_' . $uniq . '.' . $ext;
    return $filename;
}

/** Crée un livre dans la base. Retourne l'id inséré. */
function createBook(array $data)
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO livres (titre, auteur, categorie, annee_publication, disponible, image) VALUES (:titre,:auteur,:categorie,:annee,:disponible,:image)');
    $stmt->execute([
        ':titre' => $data['titre'],
        ':auteur' => $data['auteur'],
        ':categorie' => $data['categorie'] ?? null,
        ':annee' => $data['annee_publication'] ?? null,
        ':disponible' => isset($data['disponible']) ? (int)$data['disponible'] : 1,
        ':image' => $data['image'] ?? null,
    ]);
    return (int)$pdo->lastInsertId();
}

/** Met à jour un livre. Retourne true si modifié. */
function updateBook(int $id, array $data)
{
    $pdo = getPDO();
    $sql = 'UPDATE livres SET titre = :titre, auteur = :auteur, categorie = :categorie, annee_publication = :annee, disponible = :disponible, image = :image WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':titre' => $data['titre'],
        ':auteur' => $data['auteur'],
        ':categorie' => $data['categorie'] ?? null,
        ':annee' => $data['annee_publication'] ?? null,
        ':disponible' => isset($data['disponible']) ? (int)$data['disponible'] : 1,
        ':image' => $data['image'] ?? null,
        ':id' => $id,
    ]);
}

/** Supprime un livre (et ses emprunts en cascade si FK). */
function deleteBook(int $id)
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('DELETE FROM livres WHERE id = :id');
    return $stmt->execute([':id' => $id]);
}

/**
 * Récupère tous les utilisateurs
 * @param int $limit
 * @param int $offset
 * @return array
 */
function getAllUsers($limit = 10, $offset = 0)
{
    $pdo = getPDO();
    $sql = "SELECT id, nom, email, role, created_at FROM utilisateurs ORDER BY created_at DESC LIMIT :lim OFFSET :off";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Compte le nombre total d'utilisateurs
 * @return int
 */
function countUsers()
{
    $pdo = getPDO();
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
    return (int)$stmt->fetchColumn();
}

/**
 * Récupère un utilisateur par son ID
 * @param int $id
 * @return array|null
 */
function getUserById(int $id)
{
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT id, nom, email, role, created_at FROM utilisateurs WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Change le rôle d'un utilisateur
 * @param int $id
 * @param string $role
 * @return bool
 */
function changeUserRole(int $id, string $role)
{
    if (!in_array($role, ['admin', 'membre'])) {
        return false;
    }
    
    $pdo = getPDO();
    $stmt = $pdo->prepare("UPDATE utilisateurs SET role = :role WHERE id = :id");
    return $stmt->execute([':role' => $role, ':id' => $id]);
}

/**
 * Supprime un utilisateur (et ses emprunts en cascade)
 * @param int $id
 * @return bool
 */
function deleteUser(int $id)
{
    $pdo = getPDO();
    try {
        $pdo->beginTransaction();
        // Les emprunts sont supprimés en cascade
        $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :id");
        $result = $stmt->execute([':id' => $id]);
        $pdo->commit();
        return $result;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * Récupère tous les emprunts avec infos sur le livre et l'utilisateur
 * @param int $limit
 * @param int $offset
 * @param string $filter (all, active, returned)
 * @return array
 */
function getAllBorrows($limit = 10, $offset = 0, $filter = 'all')
{
    $pdo = getPDO();
    $sql = "SELECT e.id, e.id_livre, e.id_utilisateur, e.date_emprunt, e.date_retour, e.rendu,
                   l.titre as livre_titre, l.auteur as livre_auteur,
                   u.nom as user_nom, u.email as user_email
            FROM emprunts e
            JOIN livres l ON e.id_livre = l.id
            JOIN utilisateurs u ON e.id_utilisateur = u.id";

    if ($filter === 'active') {
        $sql .= " WHERE e.rendu = 0";
    } elseif ($filter === 'returned') {
        $sql .= " WHERE e.rendu = 1";
    }

    $sql .= " ORDER BY e.date_emprunt DESC LIMIT :lim OFFSET :off";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Compte le nombre total d'emprunts
 * @param string $filter (all, active, returned)
 * @return int
 */
function countBorrows($filter = 'all')
{
    $pdo = getPDO();
    $sql = "SELECT COUNT(*) FROM emprunts";

    if ($filter === 'active') {
        $sql .= " WHERE rendu = 0";
    } elseif ($filter === 'returned') {
        $sql .= " WHERE rendu = 1";
    }

    $stmt = $pdo->query($sql);
    return (int)$stmt->fetchColumn();
}

/**
 * Marque un emprunt comme retourné
 * @param int $borrowId
 * @return bool
 */
function markBorrowAsReturned(int $borrowId)
{
    $pdo = getPDO();
    try {
        $pdo->beginTransaction();

        // Récupérer l'ID du livre
        $stmt = $pdo->prepare("SELECT id_livre FROM emprunts WHERE id = :id");
        $stmt->execute([':id' => $borrowId]);
        $borrow = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$borrow) {
            throw new Exception("Emprunt non trouvé");
        }

        // Marquer comme retourné
        $stmt = $pdo->prepare("UPDATE emprunts SET rendu = 1, date_retour = CURDATE() WHERE id = :id");
        $stmt->execute([':id' => $borrowId]);

        // Mettre à jour la disponibilité du livre
        $stmt = $pdo->prepare("UPDATE livres SET disponible = 1 WHERE id = :id");
        $stmt->execute([':id' => $borrow['id_livre']]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * Récupère un emprunt par son ID
 * @param int $id
 * @return array|null
 */
function getBorrowById(int $id)
{
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT e.*, l.titre as livre_titre, u.nom as user_nom 
                          FROM emprunts e
                          JOIN livres l ON e.id_livre = l.id
                          JOIN utilisateurs u ON e.id_utilisateur = u.id
                          WHERE e.id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Calcule le nombre de jours de retard
 * @param string $dateBorrow
 * @return int (nombre de jours positif si en retard, 0 sinon)
 */
function getDaysOverdue($dateBorrow)
{
    $borrowDate = new DateTime($dateBorrow);
    $dueDate = $borrowDate->add(new DateInterval('P14D')); // 14 jours d'emprunt
    $today = new DateTime();

    if ($today > $dueDate) {
        return $today->diff($dueDate)->days;
    }
    return 0;
}

/**
 * Génère une URL de placeholder pour un livre
 * @param string $title
 * @param string $category
 * @return string URL de placeholder
 */
function getBookCoverPlaceholder($title = 'Livre', $category = 'Général')
{
    // Palette de couleurs par catégorie
    $colors = [
        'Fantasy' => '6366f1',
        'Science-Fiction' => '0ea5e9',
        'Classique' => 'd97706',
        'Développement personnel' => '10b981',
        'Histoire' => '8b5cf6',
        'Science' => 'f59e0b',
        'Général' => '6b7280',
    ];

    $color = $colors[$category] ?? '6b7280';
    
    // Générer une URL de placeholder avec https://via.placeholder.com/
    // Format: https://via.placeholder.com/200x300?text=Titre&bg=COLOR&fg=FFFFFF
    $encodedTitle = urlencode(substr($title, 0, 20));
    
    return "https://via.placeholder.com/200x300?text=" . $encodedTitle . "&bg=" . $color . "&fg=FFFFFF&font=Arial&fontSize=14&fontWeight=bold";
}

/**
 * Obtient l'URL de couverture d'un livre (image réelle ou placeholder)
 * @param array $book
 * @return string URL de l'image
 */
function getBookCoverUrl($book)
{
    if (!empty($book['image'])) {
        return 'assets/images/' . $book['image'];
    }
    return getBookCoverPlaceholder($book['titre'], $book['categorie'] ?? 'Général');
}

/**
 * Récupère les emprunts en retard pour un utilisateur
 * @param int $userId
 * @return array
 */
function getUserOverdueBorrows($userId)
{
    $pdo = getPDO();
    $sql = "SELECT e.*, l.titre as livre_titre, l.auteur 
            FROM emprunts e
            JOIN livres l ON e.id_livre = l.id
            WHERE e.id_utilisateur = :uid AND e.rendu = 0
            AND DATEDIFF(CURDATE(), e.date_emprunt) > 14
            ORDER BY e.date_emprunt ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => (int)$userId]);
    return $stmt->fetchAll() ?: [];
}

/**
 * Compte les emprunts en retard pour un utilisateur
 * @param int $userId
 * @return int
 */
function countUserOverdueBorrows($userId)
{
    $pdo = getPDO();
    $sql = "SELECT COUNT(*) FROM emprunts
            WHERE id_utilisateur = :uid AND rendu = 0
            AND DATEDIFF(CURDATE(), date_emprunt) > 14";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => (int)$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Récupère tous les emprunts en retard du système
 * @return array
 */
function getAllOverdueBorrows()
{
    $pdo = getPDO();
    $sql = "SELECT e.*, l.titre as livre_titre, l.auteur, u.nom as user_name, u.email
            FROM emprunts e
            JOIN livres l ON e.id_livre = l.id
            JOIN utilisateurs u ON e.id_utilisateur = u.id
            WHERE e.rendu = 0 AND DATEDIFF(CURDATE(), e.date_emprunt) > 14
            ORDER BY e.date_emprunt ASC";
    
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll() ?: [];
}

/**
 * Envoie un email de notification de retard
 * @param string $email
 * @param string $userName
 * @param array $overdueBorrows Array des emprunts en retard
 * @return bool
 */
function sendOverdueNotificationEmail($email, $userName, $overdueBorrows)
{
    // Configuration email (adapter selon votre serveur)
    $to = $email;
    $subject = "📚 Rappel : Livres en retard à la Bibliothèque Papyrus";
    
    // Construire le contenu HTML
    $html = "<html><body style='font-family: Arial, sans-serif; color: #333;'>";
    $html .= "<h2 style='color: #2c5aa0;'>Rappel de retard à la Bibliothèque Papyrus</h2>";
    $html .= "<p>Bonjour <strong>" . e($userName) . "</strong>,</p>";
    $html .= "<p>Vous avez <strong>" . count($overdueBorrows) . " livre(s) en retard</strong>. Veuillez les retourner dès que possible.</p>";
    $html .= "<h3>Livres en retard :</h3>";
    $html .= "<ul>";
    
    foreach ($overdueBorrows as $borrow) {
        $days = getDaysOverdue($borrow['date_emprunt']);
        $html .= "<li><strong>" . e($borrow['livre_titre']) . "</strong> par " . e($borrow['auteur']) . 
                 " (en retard de <strong>" . $days . " jour(s)</strong>)</li>";
    }
    
    $html .= "</ul>";
    $html .= "<p>Vous pouvez retourner vos livres directement sur la plateforme ou nous les apporter en personne.</p>";
    $html .= "<p>Merci pour votre compréhension.</p>";
    $html .= "<p style='color: #888; font-size: 0.9em;'>— Bibliothèque Papyrus</p>";
    $html .= "</body></html>";
    
    // Headers pour email HTML
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: notifications@papyrus-bibliotheque.local\r\n";
    
    // Envoyer l'email
    return mail($to, $subject, $html, $headers);
}

/**
 * Envoie des emails de notification pour tous les retards
 * Fonction à appeler via cron ou au chargement de page (optional)
 * @return int Nombre d'emails envoyés
 */
function sendAllOverdueNotifications()
{
    $overdueBorrows = getAllOverdueBorrows();
    $emailsSent = 0;
    $userEmails = [];
    
    // Grouper les emprunts par utilisateur
    foreach ($overdueBorrows as $borrow) {
        $userId = $borrow['id_utilisateur'];
        if (!isset($userEmails[$userId])) {
            $userEmails[$userId] = [
                'email' => $borrow['email'],
                'name' => $borrow['user_name'],
                'borrows' => []
            ];
        }
        $userEmails[$userId]['borrows'][] = $borrow;
    }
    
    // Envoyer un email par utilisateur avec tous ses retards
    foreach ($userEmails as $userData) {
        if (sendOverdueNotificationEmail($userData['email'], $userData['name'], $userData['borrows'])) {
            $emailsSent++;
        }
    }
    
    return $emailsSent;
}


