<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Modèle Book - Gestion du catalogue hybride (livres physiques et numériques)
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Security.php';

class Book
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Récupère le catalogue complet avec informations de disponibilité
     *
     * @param array $filters Filtres de recherche
     * @param int $page Page actuelle
     * @param int $limit Nombre d'éléments par page
     * @return array Résultats avec données et métadonnées
     */
    public function getCatalog(array $filters = [], int $page = 1, int $limit = 12): array
    {
        try {
            $offset = ($page - 1) * $limit;
            $conditions = [];
            $params = [];

            // Construction des conditions WHERE
            if (!empty($filters['category_id'])) {
                $conditions[] = "l.category_id = ?";
                $params[] = $filters['category_id'];
            }

            if (!empty($filters['search'])) {
                $search = '%' . $filters['search'] . '%';
                $conditions[] = "(l.titre LIKE ? OR l.auteur LIKE ? OR l.description LIKE ?)";
                $params = array_merge($params, [$search, $search, $search]);
            }

            if (!empty($filters['type'])) {
                switch ($filters['type']) {
                    case 'physique':
                        $conditions[] = "l.fichier_pdf IS NULL";
                        break;
                    case 'numerique':
                        $conditions[] = "l.fichier_pdf IS NOT NULL";
                        break;
                }
            }

            $whereClause = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

            // Requête principale avec vue optimisée
            $sql = "SELECT
                       l.id,
                       l.titre,
                       l.auteur,
                       c.nom as categorie,
                       l.isbn,
                       l.description,
                       l.image_couverture,
                       l.fichier_pdf,
                       l.date_ajout,
                       COALESCE(ex.total_exemplaires, 0) as total_exemplaires,
                       COALESCE(ex.exemplaires_disponibles, 0) as exemplaires_disponibles,
                       CASE
                           WHEN l.fichier_pdf IS NOT NULL THEN 'numerique'
                           WHEN COALESCE(ex.total_exemplaires, 0) > 0 THEN 'physique'
                           ELSE 'indisponible'
                       END as type_ressource
                   FROM livres l
                   JOIN categories c ON l.category_id = c.id
                   LEFT JOIN (
                       SELECT
                           livre_id,
                           COUNT(*) as total_exemplaires,
                           SUM(CASE WHEN LOWER(TRIM(statut)) = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles
                       FROM exemplaires
                       WHERE deleted_at IS NULL
                       GROUP BY livre_id
                   ) ex ON l.id = ex.livre_id
                   $whereClause
                   ORDER BY l.titre
                   LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $books = $this->db->fetchAll($sql, $params);

            // Compte total pour pagination
            $countSql = "SELECT COUNT(*) as total
                        FROM livres l
                        JOIN categories c ON l.category_id = c.id
                        $whereClause";
            $countParams = array_slice($params, 0, -2); // Enlever LIMIT et OFFSET
            $total = $this->db->fetch($countSql, $countParams)['total'];

            return [
                'books' => $books,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ];

        } catch (Exception $e) {
            error_log("Book GetCatalog Error: " . $e->getMessage());
            return ['books' => [], 'pagination' => []];
        }
    }

    /**
     * Récupère un livre par son ID avec toutes ses informations
     *
     * @param int $id ID du livre
     * @return array|false Données du livre ou false si introuvable
     */
    public function findById(int $id)
    {
        try {
            $sql = "SELECT
                       l.*,
                       c.nom as categorie,
                       COALESCE(ex.total_exemplaires, 0) as total_exemplaires,
                       COALESCE(ex.exemplaires_disponibles, 0) as exemplaires_disponibles,
                       CASE
                           WHEN l.fichier_pdf IS NOT NULL THEN 'numerique'
                           WHEN COALESCE(ex.total_exemplaires, 0) > 0 THEN 'physique'
                           ELSE 'indisponible'
                       END as type_ressource
                   FROM livres l
                   JOIN categories c ON l.category_id = c.id
                   LEFT JOIN (
                       SELECT
                           livre_id,
                           COUNT(*) as total_exemplaires,
                           SUM(CASE WHEN LOWER(TRIM(statut)) = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles
                       FROM exemplaires
                       WHERE deleted_at IS NULL
                       GROUP BY livre_id
                   ) ex ON l.id = ex.livre_id
                   WHERE l.id = ?
                   LIMIT 1";

            return $this->db->fetch($sql, [$id]);

        } catch (Exception $e) {
            error_log("Book FindById Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Crée un nouveau livre
     *
     * @param array $bookData Données du livre
     * @return array Résultat avec 'success' et 'book_id' ou 'error'
     */
    public function create(array $bookData): array
    {
        try {
            // Validation des données
            $validation = $this->validateBookData($bookData, true);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }

            $cleanData = $validation['data'];

            // Vérification de l'ISBN unique (si présent)
            if (!empty($cleanData['isbn'])) {
                $existing = $this->db->fetch("SELECT id FROM livres WHERE isbn = ?", [$cleanData['isbn']]);
                if ($existing) {
                    return ['success' => false, 'error' => 'Un livre avec cet ISBN existe déjà'];
                }
            }

            $sql = "INSERT INTO livres (titre, auteur, category_id, isbn, description, image_couverture, fichier_pdf)
                   VALUES (?, ?, ?, ?, ?, ?, ?)";

            $bookId = $this->db->insert($sql, [
                $cleanData['titre'],
                $cleanData['auteur'],
                $cleanData['category_id'],
                $cleanData['isbn'] ?: null,
                $cleanData['description'],
                $cleanData['image_couverture'] ?: 'default-book.jpg',
                $cleanData['fichier_pdf'] ?: null
            ]);

            $this->logBookActivity($bookId, 'BOOK_CREATED', 'Livre créé');

            return ['success' => true, 'book_id' => $bookId];

        } catch (Exception $e) {
            error_log("Book Create Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la création du livre'];
        }
    }

    /**
     * Met à jour un livre
     *
     * @param int $id ID du livre
     * @param array $bookData Nouvelles données
     * @return array Résultat avec 'success' ou 'error'
     */
    public function update(int $id, array $bookData): array
    {
        try {
            // Validation des données
            $validation = $this->validateBookData($bookData, false);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }

            $cleanData = $validation['data'];

            // Construire la requête de mise à jour dynamiquement
            $updateFields = [];
            $params = [];

            foreach ($cleanData as $field => $value) {
                if (!empty($value) || $value === null) {
                    $updateFields[] = "$field = ?";
                    $params[] = $value;
                }
            }

            if (empty($updateFields)) {
                return ['success' => false, 'error' => 'Aucune donnée à mettre à jour'];
            }

            $updateFields[] = "updated_at = CURRENT_TIMESTAMP";
            $params[] = $id;

            $sql = "UPDATE livres SET " . implode(', ', $updateFields) . " WHERE id = ?";

            $affectedRows = $this->db->update($sql, $params);

            if ($affectedRows > 0) {
                $this->logBookActivity($id, 'BOOK_UPDATED', 'Données du livre mises à jour');
                return ['success' => true];
            }

            return ['success' => false, 'error' => 'Aucune modification effectuée'];

        } catch (Exception $e) {
            error_log("Book Update Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la mise à jour'];
        }
    }

    /**
     * Supprime un livre (vérifie d'abord les emprunts actifs)
     *
     * @param int $id ID du livre
     * @return array Résultat
     */
    public function delete(int $id): array
    {
        try {
            // Vérifier qu'il n'y a pas d'emprunts en cours pour ce livre
            $activeLoans = $this->db->fetch(
                "SELECT COUNT(*) as count
                 FROM emprunts e
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id
                 WHERE ex.livre_id = ? AND e.date_retour_reel IS NULL",
                [$id]
            );

            if ($activeLoans['count'] > 0) {
                return ['success' => false, 'error' => 'Impossible de supprimer: le livre a des emprunts actifs'];
            }

            $this->db->beginTransaction();

            try {
                // Soft-delete d'abord les exemplaires liés
                $this->db->update("UPDATE exemplaires SET deleted_at = CURRENT_TIMESTAMP WHERE livre_id = ?", [$id]);

                // Puis supprimer le livre
                $result = $this->db->delete("DELETE FROM livres WHERE id = ?", [$id]);

                $this->db->commit();

                if ($result > 0) {
                    $this->logBookActivity($id, 'BOOK_DELETED', 'Livre supprimé');
                    return ['success' => true];
                }

                return ['success' => false, 'error' => 'Livre non trouvé'];

            } catch (Exception $e) {
                $this->db->rollback();
                throw $e;
            }

        } catch (Exception $e) {
            error_log("Book Delete Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la suppression'];
        }
    }

    /**
     * Récupère toutes les catégories
     *
     * @return array Liste des catégories
     */
    public function getCategories(): array
    {
        try {
            return $this->db->fetchAll("SELECT * FROM categories ORDER BY nom");
        } catch (Exception $e) {
            error_log("Book GetCategories Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les exemplaires d'un livre
     *
     * @param int $bookId ID du livre
     * @return array Liste des exemplaires
     */
    public function getExemplaires(int $bookId, bool $includeDeleted = false): array
    {
        try {
            $sql = "SELECT ex.*,
                           CASE
                               WHEN LOWER(TRIM(ex.statut)) IN ('emprunte', 'emprunté') THEN
                                   JSON_OBJECT(
                                       'emprunteur', CONCAT(u.nom, ' ', u.prenom),
                                       'uuid', u.uuid,
                                       'date_retour_prevue', e.date_retour_prevue
                                   )
                               ELSE NULL
                           END as emprunt_info
                   FROM exemplaires ex
                   LEFT JOIN emprunts e ON ex.id = e.exemplaire_id AND e.date_retour_reel IS NULL
                   LEFT JOIN users u ON e.user_id = u.id
                   WHERE ex.livre_id = ?
                   ORDER BY ex.code_barre";
            if (!$includeDeleted) {
                // Replace the WHERE clause to add deleted_at filter in a robust way
                $sql = str_replace("WHERE ex.livre_id = ?", "WHERE ex.livre_id = ? AND ex.deleted_at IS NULL", $sql);
            }

            $exemplaires = $this->db->fetchAll($sql, [$bookId]);

            // Normalise les valeurs de statut & etat pour garantir des retours cohérents
            foreach ($exemplaires as &$exemplaire) {
                $exemplaire['statut'] = $this->normalizeStatut($exemplaire['statut'] ?? '');
                $exemplaire['etat'] = $this->normalizeEtat($exemplaire['etat'] ?? '');
            }

            return $exemplaires;

        } catch (Exception $e) {
            error_log("Book GetExemplaires Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Ajoute un exemplaire physique à un livre
     *
     * @param int $bookId ID du livre
     * @param array $exemplaireData Données de l'exemplaire
     * @return array Résultat
     */
    public function addExemplaire(int $bookId, array $exemplaireData): array
    {
        try {
            // Validation du code-barre
            $barcode = Security::validateBarcode($exemplaireData['code_barre']);
            if (!$barcode) {
                return ['success' => false, 'error' => 'Format de code-barre invalide'];
            }

            // Vérification de l'unicité du code-barre
            $existing = $this->db->fetch("SELECT id FROM exemplaires WHERE code_barre = ?", [$barcode]);
            if ($existing) {
                return ['success' => false, 'error' => 'Ce code-barre existe déjà'];
            }

            $etatRaw = $exemplaireData['etat'] ?? 'bon';
            $etat = $this->normalizeEtat($etatRaw);

            $sql = "INSERT INTO exemplaires (livre_id, code_barre, etat, statut, localisation)
                   VALUES (?, ?, ?, 'disponible', ?)";

            $exemplaireId = $this->db->insert($sql, [
                $bookId,
                $barcode,
                $etat,
                $exemplaireData['localisation'] ?? 'Bibliothèque Principale'
            ]);

            $this->logBookActivity($bookId, 'EXEMPLAIRE_ADDED', 'Exemplaire ajouté: ' . $barcode);

            return ['success' => true, 'exemplaire_id' => $exemplaireId];

        } catch (Exception $e) {
            error_log("Book AddExemplaire Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de l\'ajout de l\'exemplaire'];
        }
    }

    /**
     * Met à jour un exemplaire
     *
     * @param int $exemplaireId ID de l'exemplaire
     * @param array $data Nouvelles données
     * @return array Résultat
     */
    public function updateExemplaire(int $exemplaireId, array $data): array
    {
        try {
            $updateFields = [];
            $params = [];

            $allowedFields = ['etat', 'localisation'];
            $allowedEtats = ['neuf', 'bon', 'abimé', 'abime', 'mauvais', 'acceptable'];

            foreach ($allowedFields as $field) {
                if (!isset($data[$field])) {
                    continue;
                }

                if ($field === 'etat') {
                    $normalizedEtat = $this->normalizeEtat($data[$field]);
                    if (!in_array($normalizedEtat, ['neuf', 'bon', 'abimé'])) {
                        continue; // valeur non autorisée => ignorer
                    }
                    $data[$field] = $normalizedEtat;
                }

                $updateFields[] = "$field = ?";
                $params[] = $data[$field];
            }

            if (empty($updateFields)) {
                return ['success' => false, 'error' => 'Aucune donnée valide à mettre à jour'];
            }

            $updateFields[] = "updated_at = CURRENT_TIMESTAMP";
            $params[] = $exemplaireId;

            $sql = "UPDATE exemplaires SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $result = $this->db->update($sql, $params);

            if ($result > 0) {
                return ['success' => true];
            }

            return ['success' => false, 'error' => 'Exemplaire non trouvé'];

        } catch (Exception $e) {
            error_log("Book UpdateExemplaire Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la mise à jour'];
        }
    }

    /**
     * Trouve un exemplaire par son id
     *
     * @param int $id
     * @return array|false
     */
    public function findExemplaireById(int $id, bool $includeDeleted = false)
    {
        try {
            $sql = "SELECT * FROM exemplaires WHERE id = ?";
            if (!$includeDeleted) {
                $sql .= " AND deleted_at IS NULL";
            }
            $sql .= " LIMIT 1";
            return $this->db->fetch($sql, [$id]);
        } catch (Exception $e) {
            error_log("Book FindExemplaireById Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Normalise différentes valeurs d'etat vers la valeur DB attendue
     *
     * @param string $value
     * @return string
     */
    public function normalizeEtat(string $value): string
    {
        $v = strtolower(trim($value));
        // Normalise accents pour traitements simples
        $v = str_replace(['é','è','ê','à','â','ù','ô'], ['e','e','e','a','a','u','o'], $v);

        if (in_array($v, ['abime', 'abimé', 'mauvais'])) {
            return 'abimé';
        }
        if ($v === 'acceptable') {
            return 'bon';
        }
        if ($v === 'neuf') {
            return 'neuf';
        }
        if ($v === 'bon') {
            return 'bon';
        }

        // Valeur par défaut
        return 'bon';
    }

    /**
     * Normalise différentes valeurs de statut vers la valeur DB attendue
     *
     * @param string $value
     * @return string
     */
    public function normalizeStatut(string $value): string
    {
        $v = strtolower(trim($value));
        $v = str_replace(['é','è','ê'], 'e', $v);

        if (in_array($v, ['emprunte', 'emprunté','emprunte'])) {
            return 'emprunté';
        }
        if (in_array($v, ['reserve', 'reservee', 'réservé', 'reservez'])) {
            return 'reserve';
        }
        if ($v === 'perdu') {
            return 'perdu';
        }
        if ($v === 'maintenance') {
            return 'maintenance';
        }
        return 'disponible';
    }

    /**
     * Supprime un exemplaire si aucune contrainte (emprunt actif) ne l'empêche
     *
     * @param int $exemplaireId
     * @return array
     */
    public function deleteExemplaire(int $exemplaireId): array
    {
        try {
            // Vérifier emprunts actifs
            $activeLoans = $this->db->fetch(
                "SELECT COUNT(*) as count FROM emprunts WHERE exemplaire_id = ? AND date_retour_reel IS NULL",
                [$exemplaireId]
            );

            if ($activeLoans['count'] > 0) {
                return ['success' => false, 'error' => 'Impossible de supprimer: l\'exemplaire a des emprunts actifs'];
            }

            $exemplaire = $this->findExemplaireById($exemplaireId);
            if (!$exemplaire) {
                return ['success' => false, 'error' => 'Exemplaire non trouvé'];
            }

            // Vérifier que l'exemplaire est bien disponible avant suppression
            $statutNormalized = $this->normalizeStatut($exemplaire['statut'] ?? '');
            if ($statutNormalized !== 'disponible') {
                return ['success' => false, 'error' => 'L\'exemplaire n\'est pas disponible et ne peut être supprimé'];
            }

            // Soft delete: set deleted_at
            $result = $this->db->update("UPDATE exemplaires SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?", [$exemplaireId]);
            if ($result > 0) {
                $this->logBookActivity($exemplaire['livre_id'], 'EXEMPLAIRE_SOFT_DELETED', 'Exemplaire supprimé (soft): ' . $exemplaire['code_barre']);
                return ['success' => true];
            }

            return ['success' => false, 'error' => 'Erreur lors de la suppression'];

        } catch (Exception $e) {
            error_log("Book DeleteExemplaire Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur interne lors de la suppression'];
        }
    }

    /**
     * Restore a soft-deleted exemplaire
     *
     * @param int $exemplaireId
     * @return array
     */
    public function restoreExemplaire(int $exemplaireId): array
    {
        try {
            $exemplaire = $this->findExemplaireById($exemplaireId, true);
            if (!$exemplaire) {
                return ['success' => false, 'error' => 'Exemplaire non trouvé'];
            }
            $result = $this->db->update("UPDATE exemplaires SET deleted_at = NULL WHERE id = ?", [$exemplaireId]);
            if ($result > 0) {
                $this->logBookActivity($exemplaire['livre_id'], 'EXEMPLAIRE_RESTORED', 'Exemplaire restauré: ' . $exemplaire['code_barre']);
                return ['success' => true];
            }
            return ['success' => false, 'error' => 'Impossible de restaurer'];
        } catch (Exception $e) {
            error_log("Book RestoreExemplaire Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la restauration'];
        }
    }
    

    /**
     * Retourne les labels pour l'etat d'un exemplaire et classes bootstrap
     *
     * Les clés contiennent plusieurs variantes possibles (accents/non accents)
     * pour résister aux différences de données historiques.
     *
     * @return array
     */
    public function getEtatMappings(): array
    {
        return [
            'neuf' => ['label' => 'Neuf', 'class' => 'success'],
            'bon' => ['label' => 'Bon', 'class' => 'info'],
            'acceptable' => ['label' => 'Acceptable', 'class' => 'warning'],
            'abime' => ['label' => 'Endommagé', 'class' => 'danger'],
            'abimé' => ['label' => 'Endommagé', 'class' => 'danger'],
            'mauvais' => ['label' => 'Mauvais', 'class' => 'danger']
        ];
    }

    /**
     * Retourne les labels pour le statut d'un exemplaire et classes bootstrap
     *
     * @return array
     */
    public function getStatutMappings(): array
    {
        return [
            'disponible' => ['label' => 'Disponible', 'class' => 'success'],
            'emprunte' => ['label' => 'Emprunté', 'class' => 'primary'],
            'emprunté' => ['label' => 'Emprunté', 'class' => 'primary'],
            'reserve' => ['label' => 'Réservé', 'class' => 'warning'],
            'reservee' => ['label' => 'Réservé', 'class' => 'warning'],
            'perdu' => ['label' => 'Perdu', 'class' => 'danger'],
            'endommage' => ['label' => 'Endommagé', 'class' => 'secondary'],
            'endommagé' => ['label' => 'Endommagé', 'class' => 'secondary']
        ];
    }

    /**
     * Recherche dans le catalogue
     *
     * @param string $query Terme de recherche
     * @param int $limit Limite de résultats
     * @return array Résultats de recherche
     */
    public function search(string $query, int $limit = 10): array
    {
        try {
            $search = '%' . Security::sanitizeString($query) . '%';

            $sql = "SELECT
                       l.id,
                       l.titre,
                       l.auteur,
                       c.nom as categorie,
                       l.image_couverture,
                       l.fichier_pdf,
                       COALESCE(ex.exemplaires_disponibles, 0) as exemplaires_disponibles,
                       CASE
                           WHEN l.fichier_pdf IS NOT NULL THEN 'numerique'
                           WHEN COALESCE(ex.total_exemplaires, 0) > 0 THEN 'physique'
                           ELSE 'indisponible'
                       END as type_ressource,
                       CASE
                           WHEN l.titre LIKE ? THEN 3
                           WHEN l.auteur LIKE ? THEN 2
                           WHEN l.description LIKE ? THEN 1
                           ELSE 0
                       END as relevance
                   FROM livres l
                   JOIN categories c ON l.category_id = c.id
                   LEFT JOIN (
                       SELECT
                           livre_id,
                           COUNT(*) as total_exemplaires,
                           SUM(CASE WHEN LOWER(TRIM(statut)) = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles
                       FROM exemplaires
                       WHERE deleted_at IS NULL
                       GROUP BY livre_id
                   ) ex ON l.id = ex.livre_id
                   WHERE (l.titre LIKE ? OR l.auteur LIKE ? OR l.description LIKE ?)
                   ORDER BY relevance DESC, l.titre
                   LIMIT ?";

            return $this->db->fetchAll($sql, [$search, $search, $search, $search, $search, $search, $limit]);

        } catch (Exception $e) {
            error_log("Book Search Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les statistiques des livres
     *
     * @return array Statistiques
     */
    public function getStats(): array
    {
        try {
                 $sql = "SELECT
                       COUNT(DISTINCT l.id) as total_livres,
                       COUNT(DISTINCT CASE WHEN l.fichier_pdf IS NOT NULL THEN l.id END) as livres_numeriques,
                       COUNT(DISTINCT CASE WHEN ex.id IS NOT NULL THEN l.id END) as livres_physiques,
                       COUNT(ex.id) as total_exemplaires,
                       SUM(CASE WHEN LOWER(TRIM(ex.statut)) = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles,
                       SUM(CASE WHEN LOWER(TRIM(ex.statut)) IN ('emprunte', 'emprunté') THEN 1 ELSE 0 END) as exemplaires_empruntes,
                       COUNT(DISTINCT c.id) as total_categories
                   FROM livres l
                     LEFT JOIN exemplaires ex ON l.id = ex.livre_id AND ex.deleted_at IS NULL
                   LEFT JOIN categories c ON l.category_id = c.id";

            $stats = $this->db->fetch($sql);

            // Statistiques par catégorie
            $statsCat = $this->db->fetchAll(
                "SELECT c.nom, COUNT(l.id) as nombre_livres
                 FROM categories c
                 LEFT JOIN livres l ON c.id = l.category_id
                 GROUP BY c.id, c.nom
                 ORDER BY nombre_livres DESC"
            );

            $stats['par_categorie'] = $statsCat;

            return $stats ?: [];

        } catch (Exception $e) {
            error_log("Book GetStats Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Valide les données d'un livre
     *
     * @param array $data Données à valider
     * @param bool $isCreation True si c'est une création
     * @return array Résultat de validation
     */
    private function validateBookData(array $data, bool $isCreation = false): array
    {
        $rules = [
            'titre' => ['max_length' => 255],
            'auteur' => ['max_length' => 200],
            'category_id' => [],
            'isbn' => [],
            'description' => [],
            'image_couverture' => ['max_length' => 255],
            'fichier_pdf' => ['max_length' => 255]
        ];

        if ($isCreation) {
            $rules['titre'][] = 'required';
            $rules['auteur'][] = 'required';
            $rules['category_id'][] = 'required';
        }

        $validation = Security::validateFormData($data, $rules);

        // Validation spécifique de la catégorie
        if (!empty($data['category_id'])) {
            $category = $this->db->fetch("SELECT id FROM categories WHERE id = ?", [$data['category_id']]);
            if (!$category) {
                $validation['errors']['category_id'][] = 'Catégorie invalide';
                $validation['valid'] = false;
            }
        }

        // Validation de l'ISBN si présent
        if (!empty($data['isbn'])) {
            $validISBN = Security::validateISBN($data['isbn']);
            if ($validISBN === false) {
                $validation['errors']['isbn'][] = 'Format ISBN invalide';
                $validation['valid'] = false;
            } else {
                $validation['data']['isbn'] = $validISBN;
            }
        }

        return $validation;
    }

    /**
     * Enregistre une activité livre dans les logs
     *
     * @param int $bookId ID du livre
     * @param string $action Action effectuée
     * @param string $details Détails de l'action
     */
    private function logBookActivity(int $bookId, string $action, string $details = ''): void
    {
        try {
            $sql = "INSERT INTO logs_activite (user_id, action, table_concernee, enregistrement_id, details, ip_address, user_agent)
                   VALUES (?, ?, 'livres', ?, ?, ?, ?)";

            $this->db->insert($sql, [
                Session::get('user_id'),
                $action,
                $bookId,
                json_encode(['details' => $details]),
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("Book Activity Log Error: " . $e->getMessage());
        }
    }

    /**
     * Vérifie si un fichier PDF existe pour un livre numérique
     *
     * @param string $filename Nom du fichier
     * @return bool True si le fichier existe
     */
    public function isPDFAvailable(string $filename): bool
    {
        $filepath = __DIR__ . '/../public/uploads/' . $filename;
        return file_exists($filepath) && is_readable($filepath);
    }

    /**
     * Récupère les livres les plus populaires (les plus empruntés)
     *
     * @param int $limit Nombre de livres à retourner
     * @return array Liste des livres populaires
     */
    public function getPopularBooks(int $limit = 5): array
    {
        try {
            $sql = "SELECT
                       l.id,
                       l.titre,
                       l.auteur,
                       c.nom as categorie,
                       l.image_couverture,
                       COUNT(e.id) as nombre_emprunts,
                       COALESCE(ex.exemplaires_disponibles, 0) as exemplaires_disponibles
                   FROM livres l
                   JOIN categories c ON l.category_id = c.id
                   LEFT JOIN exemplaires ex_all ON l.id = ex_all.livre_id AND ex_all.deleted_at IS NULL
                   LEFT JOIN emprunts e ON ex_all.id = e.exemplaire_id
                   LEFT JOIN (
                       SELECT
                           livre_id,
                           SUM(CASE WHEN LOWER(TRIM(statut)) = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles
                       FROM exemplaires
                       WHERE deleted_at IS NULL
                       GROUP BY livre_id
                   ) ex ON l.id = ex.livre_id
                   GROUP BY l.id, l.titre, l.auteur, c.nom, l.image_couverture, ex.exemplaires_disponibles
                   HAVING nombre_emprunts > 0
                   ORDER BY nombre_emprunts DESC, l.titre
                   LIMIT ?";

            return $this->db->fetchAll($sql, [$limit]);

        } catch (Exception $e) {
            error_log("Book GetPopularBooks Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les nouveaux livres ajoutés récemment
     *
     * @param int $days Nombre de jours
     * @param int $limit Limite de résultats
     * @return array Liste des nouveaux livres
     */
    public function getNewBooks(int $days = 30, int $limit = 5): array
    {
        try {
            $sql = "SELECT
                       l.id,
                       l.titre,
                       l.auteur,
                       c.nom as categorie,
                       l.image_couverture,
                       l.date_ajout,
                       l.fichier_pdf,
                       COALESCE(ex.exemplaires_disponibles, 0) as exemplaires_disponibles,
                       CASE
                           WHEN l.fichier_pdf IS NOT NULL THEN 'numerique'
                           WHEN COALESCE(ex.total_exemplaires, 0) > 0 THEN 'physique'
                           ELSE 'indisponible'
                       END as type_ressource
                   FROM livres l
                   JOIN categories c ON l.category_id = c.id
                   LEFT JOIN (
                       SELECT
                           livre_id,
                           COUNT(*) as total_exemplaires,
                           SUM(CASE WHEN LOWER(TRIM(statut)) = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles
                       FROM exemplaires
                       WHERE deleted_at IS NULL
                       GROUP BY livre_id
                   ) ex ON l.id = ex.livre_id
                   WHERE l.date_ajout >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                   ORDER BY l.date_ajout DESC
                   LIMIT ?";

            return $this->db->fetchAll($sql, [$days, $limit]);

        } catch (Exception $e) {
            error_log("Book GetNewBooks Error: " . $e->getMessage());
            return [];
        }
    }
}
