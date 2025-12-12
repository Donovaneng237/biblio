<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Modèle Loan - Gestion des emprunts de livres
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Security.php';
require_once __DIR__ . '/../utils/Session.php';
require_once __DIR__ . '/../models/Book.php';

class Loan
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Valide un nouvel emprunt (admin saisit matricule + code-barre)
     *
     * @param string $matricule UUID/matricule de l'étudiant
     * @param string $codeBarreExemplaire Code-barre de l'exemplaire
     * @param int $adminId ID de l'admin qui valide
     * @return array Résultat avec 'success' et détails
     */
    public function validateLoan(string $matricule, string $codeBarreExemplaire, int $adminId): array
    {
        try {
            $this->db->beginTransaction();

            // 1. Vérifier l'utilisateur
            $user = $this->db->fetch(
                "SELECT id, uuid, nom, prenom, role FROM users WHERE uuid = ? AND role IN ('etudiant', 'enseignant')",
                [$matricule]
            );

            if (!$user) {
                $this->db->rollback();
                return ['success' => false, 'error' => 'Matricule utilisateur invalide ou utilisateur non autorisé'];
            }

            // 2. Vérifier que l'utilisateur peut emprunter (limite de 5 emprunts actifs)
            $activeLoans = $this->db->fetch(
                "SELECT COUNT(*) as count FROM emprunts WHERE user_id = ? AND date_retour_reel IS NULL",
                [$user['id']]
            );

            if ($activeLoans['count'] >= 5) {
                $this->db->rollback();
                return ['success' => false, 'error' => 'Limite d\'emprunts atteinte (5 maximum)'];
            }

            // 3. Vérifier l'exemplaire
            $exemplaire = $this->db->fetch(
                "SELECT ex.id, ex.statut, l.titre, l.auteur
                 FROM exemplaires ex
                 JOIN livres l ON ex.livre_id = l.id
                 WHERE ex.code_barre = ? AND ex.deleted_at IS NULL",
                [$codeBarreExemplaire]
            );

            if (!$exemplaire) {
                $this->db->rollback();
                return ['success' => false, 'error' => 'Code-barre exemplaire invalide'];
            }

            // Normalize statut for robust comparison
            $bookModel = new Book();
            $statutNorm = $bookModel->normalizeStatut($exemplaire['statut'] ?? '');
            if ($statutNorm !== 'disponible') {
                $this->db->rollback();
                return ['success' => false, 'error' => 'Exemplaire non disponible (statut: ' . $exemplaire['statut'] . ')'];
            }

            // 4. Calculer la date de retour (+14 jours)
            $dateRetourPrevue = date('Y-m-d', strtotime('+14 days'));

            // 5. Créer l'emprunt
            $loanId = $this->db->insert(
                "INSERT INTO emprunts (user_id, exemplaire_id, date_retour_prevue, admin_validation_id)
                 VALUES (?, ?, ?, ?)",
                [$user['id'], $exemplaire['id'], $dateRetourPrevue, $adminId]
            );

            // 6. Mettre à jour le statut de l'exemplaire
            $this->db->update(
                "UPDATE exemplaires SET statut = 'emprunté', updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$exemplaire['id']]
            );

            $this->db->commit();

            // Log de l'activité
            $this->logLoanActivity($loanId, 'LOAN_VALIDATED',
                "Emprunt validé - Utilisateur: {$user['nom']} {$user['prenom']} - Livre: {$exemplaire['titre']}");

            return [
                'success' => true,
                'loan_id' => $loanId,
                'user' => $user,
                'livre' => ['titre' => $exemplaire['titre'], 'auteur' => $exemplaire['auteur']],
                'date_retour_prevue' => $dateRetourPrevue,
                'message' => 'Emprunt validé avec succès'
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Loan Validate Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la validation de l\'emprunt'];
        }
    }

    /**
     * Valide un retour de livre (admin scanne le code-barre)
     *
     * @param string $codeBarreExemplaire Code-barre de l'exemplaire
     * @param int $adminId ID de l'admin qui valide le retour
     * @return array Résultat avec 'success' et détails
     */
    public function validateReturn(string $codeBarreExemplaire, int $adminId): array
    {
        try {
            $this->db->beginTransaction();

            // 1. Trouver l'emprunt actif pour cet exemplaire
            $emprunt = $this->db->fetch(
                "SELECT e.id, e.user_id, e.date_emprunt, e.date_retour_prevue,
                        u.uuid, u.nom, u.prenom,
                        ex.id as exemplaire_id,
                        l.titre, l.auteur
                 FROM emprunts e
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id AND ex.deleted_at IS NULL
                 JOIN livres l ON ex.livre_id = l.id
                 JOIN users u ON e.user_id = u.id
                 WHERE ex.code_barre = ? AND e.date_retour_reel IS NULL
                 LIMIT 1",
                [$codeBarreExemplaire]
            );

            if (!$emprunt) {
                $this->db->rollback();
                return ['success' => false, 'error' => 'Aucun emprunt actif trouvé pour ce code-barre'];
            }

            // 2. Calculer si le retour est en retard
            $dateActuelle = date('Y-m-d');
            $enRetard = $dateActuelle > $emprunt['date_retour_prevue'];
            $joursRetard = $enRetard ? (strtotime($dateActuelle) - strtotime($emprunt['date_retour_prevue'])) / 86400 : 0;

            // 3. Marquer l'emprunt comme retourné
            $this->db->update(
                "UPDATE emprunts SET date_retour_reel = CURRENT_TIMESTAMP WHERE id = ?",
                [$emprunt['id']]
            );

            // 4. Libérer l'exemplaire
            $this->db->update(
                "UPDATE exemplaires SET statut = 'disponible', updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$emprunt['exemplaire_id']]
            );

            $this->db->commit();

            // Log de l'activité
            $this->logLoanActivity($emprunt['id'], 'LOAN_RETURNED',
                "Retour validé - Utilisateur: {$emprunt['nom']} {$emprunt['prenom']} - Livre: {$emprunt['titre']}" .
                ($enRetard ? " - RETARD: $joursRetard jour(s)" : ""));

            return [
                'success' => true,
                'loan_id' => $emprunt['id'],
                'user' => [
                    'uuid' => $emprunt['uuid'],
                    'nom' => $emprunt['nom'],
                    'prenom' => $emprunt['prenom']
                ],
                'livre' => [
                    'titre' => $emprunt['titre'],
                    'auteur' => $emprunt['auteur']
                ],
                'date_emprunt' => $emprunt['date_emprunt'],
                'date_retour_prevue' => $emprunt['date_retour_prevue'],
                'en_retard' => $enRetard,
                'jours_retard' => (int)$joursRetard,
                'message' => $enRetard ?
                    "Retour validé avec $joursRetard jour(s) de retard" :
                    'Retour validé dans les délais'
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Loan Return Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la validation du retour'];
        }
    }

    /**
     * Récupère les emprunts actifs avec informations détaillées
     *
     * @param array $filters Filtres de recherche
     * @param int $page Page actuelle
     * @param int $limit Nombre d'éléments par page
     * @return array Résultats avec données et métadonnées
     */
    public function getActiveLoans(array $filters = [], int $page = 1, int $limit = 20): array
    {
        try {
            $offset = ($page - 1) * $limit;
            $conditions = ["e.date_retour_reel IS NULL"];
            $params = [];

            // Construction des conditions WHERE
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

            if (!empty($filters['status'])) {
                switch ($filters['status']) {
                    case 'overdue':
                        $conditions[] = "e.date_retour_prevue < CURDATE()";
                        break;
                    case 'due_soon':
                        $conditions[] = "e.date_retour_prevue BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)";
                        break;
                    case 'normal':
                        $conditions[] = "e.date_retour_prevue > DATE_ADD(CURDATE(), INTERVAL 3 DAY)";
                        break;
                }
            }

            $whereClause = 'WHERE ' . implode(' AND ', $conditions);

            // Requête principale
            $sql = "SELECT
                       e.id,
                       e.date_emprunt,
                       e.date_retour_prevue,
                       u.id as user_id,
                       u.uuid,
                       u.nom,
                       u.prenom,
                       u.filiere_departement,
                       l.id as livre_id,
                       l.titre,
                       l.auteur,
                       ex.code_barre,
                       ex.etat,
                       DATEDIFF(e.date_retour_prevue, CURDATE()) as jours_restants,
                       CASE
                           WHEN CURDATE() > e.date_retour_prevue THEN 'En retard'
                           WHEN DATEDIFF(e.date_retour_prevue, CURDATE()) <= 3 THEN 'Bientôt dû'
                           ELSE 'En cours'
                       END as statut_emprunt,
                       CASE
                           WHEN CURDATE() > e.date_retour_prevue THEN DATEDIFF(CURDATE(), e.date_retour_prevue)
                           ELSE 0
                       END as jours_retard
                   FROM emprunts e
                   JOIN users u ON e.user_id = u.id
                   JOIN exemplaires ex ON e.exemplaire_id = ex.id
                   JOIN livres l ON ex.livre_id = l.id
                   $whereClause
                   ORDER BY
                       CASE
                           WHEN CURDATE() > e.date_retour_prevue THEN 1
                           WHEN DATEDIFF(e.date_retour_prevue, CURDATE()) <= 3 THEN 2
                           ELSE 3
                       END,
                       e.date_retour_prevue ASC
                   LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $loans = $this->db->fetchAll($sql, $params);

            // Compte total pour pagination
            $countSql = "SELECT COUNT(*) as total
                        FROM emprunts e
                        JOIN users u ON e.user_id = u.id
                        JOIN exemplaires ex ON e.exemplaire_id = ex.id
                        JOIN livres l ON ex.livre_id = l.id
                        $whereClause";
            $countParams = array_slice($params, 0, -2);
            $total = $this->db->fetch($countSql, $countParams)['total'];

            return [
                'loans' => $loans,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ];

        } catch (Exception $e) {
            error_log("Loan GetActiveLoans Error: " . $e->getMessage());
            return ['loans' => [], 'pagination' => []];
        }
    }

    /**
     * Récupère l'historique des emprunts d'un utilisateur
     *
     * @param int $userId ID de l'utilisateur
     * @param int $page Page actuelle
     * @param int $limit Nombre d'éléments par page
     * @return array Historique des emprunts
     */
    public function getUserLoanHistory(int $userId, int $page = 1, int $limit = 10): array
    {
        try {
            $offset = ($page - 1) * $limit;

            $sql = "SELECT
                       e.id,
                       e.date_emprunt,
                       e.date_retour_prevue,
                       e.date_retour_reel,
                       l.titre,
                       l.auteur,
                       ex.code_barre,
                       CASE
                           WHEN e.date_retour_reel IS NULL THEN 'En cours'
                           WHEN e.date_retour_reel <= e.date_retour_prevue THEN 'Rendu à temps'
                           ELSE 'Rendu en retard'
                       END as statut,
                       CASE
                           WHEN e.date_retour_reel IS NOT NULL AND e.date_retour_reel > e.date_retour_prevue
                           THEN DATEDIFF(e.date_retour_reel, e.date_retour_prevue)
                           ELSE 0
                       END as jours_retard
                   FROM emprunts e
                   JOIN exemplaires ex ON e.exemplaire_id = ex.id
                   JOIN livres l ON ex.livre_id = l.id
                   WHERE e.user_id = ?
                   ORDER BY e.date_emprunt DESC
                   LIMIT ? OFFSET ?";

            $loans = $this->db->fetchAll($sql, [$userId, $limit, $offset]);

            // Compte total
            $total = $this->db->fetch(
                "SELECT COUNT(*) as total FROM emprunts WHERE user_id = ?",
                [$userId]
            )['total'];

            return [
                'loans' => $loans,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => ceil($total / $limit),
                    'total_items' => $total,
                    'items_per_page' => $limit
                ]
            ];

        } catch (Exception $e) {
            error_log("Loan GetUserHistory Error: " . $e->getMessage());
            return ['loans' => [], 'pagination' => []];
        }
    }

    /**
     * Récupère les statistiques des emprunts
     *
     * @return array Statistiques détaillées
     */
    public function getStats(): array
    {
        try {
            $sql = "SELECT
                       COUNT(CASE WHEN date_retour_reel IS NULL THEN 1 END) as emprunts_actifs,
                       COUNT(CASE WHEN date_retour_reel IS NOT NULL THEN 1 END) as emprunts_retournes,
                       COUNT(CASE WHEN date_retour_reel IS NULL AND date_retour_prevue < CURDATE() THEN 1 END) as emprunts_en_retard,
                       COUNT(CASE WHEN date_retour_reel IS NULL AND date_retour_prevue BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY) THEN 1 END) as emprunts_bientot_dus,
                       COUNT(*) as total_emprunts,
                       AVG(CASE WHEN date_retour_reel IS NOT NULL THEN DATEDIFF(date_retour_reel, date_emprunt) END) as duree_moyenne_emprunt
                   FROM emprunts";

            $stats = $this->db->fetch($sql);

            // Compter les exemplaires signalés comme "perdu"
            $lost = $this->db->fetch("SELECT COUNT(*) as lost_count FROM exemplaires WHERE LOWER(TRIM(statut)) = 'perdu' AND deleted_at IS NULL");
            $stats['lost_books'] = (int)($lost['lost_count'] ?? 0);

            // Statistiques par mois (12 derniers mois)
            $monthlyStats = $this->db->fetchAll(
                "SELECT
                    DATE_FORMAT(date_emprunt, '%Y-%m') as mois,
                    COUNT(*) as nombre_emprunts,
                    COUNT(CASE WHEN date_retour_reel IS NOT NULL AND date_retour_reel <= date_retour_prevue THEN 1 END) as retours_a_temps,
                    COUNT(CASE WHEN date_retour_reel IS NOT NULL AND date_retour_reel > date_retour_prevue THEN 1 END) as retours_en_retard
                 FROM emprunts
                 WHERE date_emprunt >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                 GROUP BY DATE_FORMAT(date_emprunt, '%Y-%m')
                 ORDER BY mois DESC
                 LIMIT 12"
            );

            // Top des utilisateurs les plus actifs
            $topUsers = $this->db->fetchAll(
                "SELECT
                    u.uuid,
                    u.nom,
                    u.prenom,
                    u.role,
                    COUNT(e.id) as nombre_emprunts,
                    COUNT(CASE WHEN e.date_retour_reel IS NULL THEN 1 END) as emprunts_actifs
                 FROM users u
                 JOIN emprunts e ON u.id = e.user_id
                 GROUP BY u.id, u.uuid, u.nom, u.prenom, u.role
                 ORDER BY nombre_emprunts DESC
                 LIMIT 10"
            );

            return [
                'general' => $stats,
                'par_mois' => $monthlyStats,
                'top_utilisateurs' => $topUsers
            ];

        } catch (Exception $e) {
            error_log("Loan GetStats Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Prolonge un emprunt (ajoute 7 jours, max 1 prolongation)
     *
     * @param int $loanId ID de l'emprunt
     * @param int $adminId ID de l'admin qui autorise
     * @return array Résultat
     */
    public function extendLoan(int $loanId, int $adminId): array
    {
        try {
            // Vérifier que l'emprunt existe et peut être prolongé
            $loan = $this->db->fetch(
                "SELECT e.*, u.nom, u.prenom, l.titre
                 FROM emprunts e
                 JOIN users u ON e.user_id = u.id
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id
                 JOIN livres l ON ex.livre_id = l.id
                 WHERE e.id = ? AND e.date_retour_reel IS NULL",
                [$loanId]
            );

            if (!$loan) {
                return ['success' => false, 'error' => 'Emprunt non trouvé ou déjà retourné'];
            }

            // Vérifier s'il n'y a pas déjà eu une prolongation (ajout +7 jours à la date prévue)
            $originalReturnDate = date('Y-m-d', strtotime($loan['date_emprunt'] . ' +14 days'));
            if ($loan['date_retour_prevue'] !== $originalReturnDate) {
                return ['success' => false, 'error' => 'Cet emprunt a déjà été prolongé'];
            }

            // Prolonger de 7 jours
            $newReturnDate = date('Y-m-d', strtotime($loan['date_retour_prevue'] . ' +7 days'));

            $this->db->update(
                "UPDATE emprunts SET date_retour_prevue = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$newReturnDate, $loanId]
            );

            $this->logLoanActivity($loanId, 'LOAN_EXTENDED',
                "Emprunt prolongé - Nouvelle date: $newReturnDate");

            return [
                'success' => true,
                'new_return_date' => $newReturnDate,
                'message' => 'Emprunt prolongé de 7 jours'
            ];

        } catch (Exception $e) {
            error_log("Loan Extend Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors de la prolongation'];
        }
    }

    /**
     * Marque un livre comme perdu
     *
     * @param string $codeBarreExemplaire Code-barre de l'exemplaire
     * @param int $adminId ID de l'admin
     * @param string $notes Notes sur la perte
     * @return array Résultat
     */
    public function markAsLost(string $codeBarreExemplaire, int $adminId, string $notes = ''): array
    {
        try {
            $this->db->beginTransaction();

            // Trouver l'emprunt actif
            $emprunt = $this->db->fetch(
                "SELECT e.id, e.user_id, ex.id as exemplaire_id, u.nom, u.prenom, l.titre
                 FROM emprunts e
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id
                 JOIN livres l ON ex.livre_id = l.id
                 JOIN users u ON e.user_id = u.id
                 WHERE ex.code_barre = ? AND e.date_retour_reel IS NULL",
                [$codeBarreExemplaire]
            );

            if (!$emprunt) {
                $this->db->rollback();
                return ['success' => false, 'error' => 'Aucun emprunt actif trouvé'];
            }

            // Marquer l'emprunt comme terminé avec note
            $this->db->update(
                "UPDATE emprunts SET date_retour_reel = CURRENT_TIMESTAMP, notes = ? WHERE id = ?",
                ["PERDU: $notes", $emprunt['id']]
            );

            // Marquer l'exemplaire comme perdu
            $this->db->update(
                "UPDATE exemplaires SET statut = 'perdu', updated_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$emprunt['exemplaire_id']]
            );

            $this->db->commit();

            $this->logLoanActivity($emprunt['id'], 'BOOK_MARKED_LOST',
                "Livre marqué comme perdu - Notes: $notes");

            return [
                'success' => true,
                'message' => 'Livre marqué comme perdu'
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Loan MarkAsLost Error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur lors du marquage'];
        }
    }

    /**
     * Envoie des rappels pour les emprunts en retard ou bientôt dus
     *
     * @return array Nombre de rappels envoyés
     */
    public function sendReminders(): array
    {
        try {
            // Emprunts en retard
            $overdueLoans = $this->db->fetchAll(
                "SELECT e.id, u.email, u.nom, u.prenom, l.titre, e.date_retour_prevue,
                        DATEDIFF(CURDATE(), e.date_retour_prevue) as jours_retard
                 FROM emprunts e
                 JOIN users u ON e.user_id = u.id
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id
                 JOIN livres l ON ex.livre_id = l.id
                 WHERE e.date_retour_reel IS NULL
                   AND e.date_retour_prevue < CURDATE()"
            );

            // Emprunts bientôt dus (3 jours)
            $dueSoonLoans = $this->db->fetchAll(
                "SELECT e.id, u.email, u.nom, u.prenom, l.titre, e.date_retour_prevue
                 FROM emprunts e
                 JOIN users u ON e.user_id = u.id
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id
                 JOIN livres l ON ex.livre_id = l.id
                 WHERE e.date_retour_reel IS NULL
                   AND e.date_retour_prevue BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)"
            );

            // En production, ici on enverrait les emails
            // Pour l'instant, on log juste les rappels

            foreach ($overdueLoans as $loan) {
                $this->logLoanActivity($loan['id'], 'REMINDER_OVERDUE',
                    "Rappel envoyé - Retard: {$loan['jours_retard']} jour(s)");
            }

            foreach ($dueSoonLoans as $loan) {
                $this->logLoanActivity($loan['id'], 'REMINDER_DUE_SOON',
                    "Rappel envoyé - À retourner le: {$loan['date_retour_prevue']}");
            }

            return [
                'overdue_reminders' => count($overdueLoans),
                'due_soon_reminders' => count($dueSoonLoans),
                'total_reminders' => count($overdueLoans) + count($dueSoonLoans)
            ];

        } catch (Exception $e) {
            error_log("Loan SendReminders Error: " . $e->getMessage());
            return ['overdue_reminders' => 0, 'due_soon_reminders' => 0, 'total_reminders' => 0];
        }
    }

    /**
     * Enregistre une activité emprunt dans les logs
     *
     * @param int $loanId ID de l'emprunt
     * @param string $action Action effectuée
     * @param string $details Détails de l'action
     */
    private function logLoanActivity(int $loanId, string $action, string $details = ''): void
    {
        try {
            $sql = "INSERT INTO logs_activite (user_id, action, table_concernee, enregistrement_id, details, ip_address, user_agent)
                   VALUES (?, ?, 'emprunts', ?, ?, ?, ?)";

            $this->db->insert($sql, [
                Session::get('user_id'),
                $action,
                $loanId,
                json_encode(['details' => $details]),
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("Loan Activity Log Error: " . $e->getMessage());
        }
    }

    /**
     * Vérifie si un utilisateur a des emprunts en retard
     *
     * @param int $userId ID de l'utilisateur
     * @return array Information sur les retards
     */
    public function hasOverdueLoans(int $userId): array
    {
        try {
            $overdueLoans = $this->db->fetchAll(
                "SELECT e.id, l.titre, e.date_retour_prevue,
                        DATEDIFF(CURDATE(), e.date_retour_prevue) as jours_retard
                 FROM emprunts e
                 JOIN exemplaires ex ON e.exemplaire_id = ex.id
                 JOIN livres l ON ex.livre_id = l.id
                 WHERE e.user_id = ? AND e.date_retour_reel IS NULL
                   AND e.date_retour_prevue < CURDATE()",
                [$userId]
            );

            return [
                'has_overdue' => count($overdueLoans) > 0,
                'overdue_count' => count($overdueLoans),
                'overdue_loans' => $overdueLoans
            ];

        } catch (Exception $e) {
            error_log("Loan HasOverdue Error: " . $e->getMessage());
            return ['has_overdue' => false, 'overdue_count' => 0, 'overdue_loans' => []];
        }
    }
}
