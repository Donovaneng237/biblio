<?php
/**
 * Simple loan report
 */
require_once __DIR__ . '/../config/database.php';
$db = Database::getInstance();

try {
    echo "=== Active loans ===\n";
    $rows = $db->fetchAll("SELECT e.id AS loan_id, u.uuid, u.nom, u.prenom, ex.code_barre, ex.deleted_at, e.date_emprunt, e.date_retour_prevue
                           FROM emprunts e
                           JOIN users u ON e.user_id = u.id
                           JOIN exemplaires ex ON e.exemplaire_id = ex.id
                           WHERE e.date_retour_reel IS NULL
                           ORDER BY e.date_emprunt DESC");
    foreach ($rows as $r) {
        printf("loan_id=%d user=%s %s code_barre=%s deleted_at=%s date_emprunt=%s ret_prevue=%s\n",
            $r['loan_id'], $r['nom'], $r['prenom'], $r['code_barre'], $r['deleted_at'] ?: 'NULL', $r['date_emprunt'], $r['date_retour_prevue']);
    }

    echo "\n=== Active loans referencing soft-deleted exemplaires ===\n";
    $rows2 = $db->fetchAll("SELECT e.id AS loan_id, u.uuid, u.nom, u.prenom, ex.code_barre, ex.deleted_at
                           FROM emprunts e
                           JOIN users u ON e.user_id = u.id
                           JOIN exemplaires ex ON e.exemplaire_id = ex.id
                           WHERE e.date_retour_reel IS NULL AND ex.deleted_at IS NOT NULL");
    foreach ($rows2 as $r) {
        printf("loan_id=%d user=%s %s code_barre=%s deleted_at=%s\n", $r['loan_id'], $r['nom'], $r['prenom'], $r['code_barre'], $r['deleted_at']);
    }

    echo "\n=== Active loans per user (top 10) ===\n";
    $rows3 = $db->fetchAll("SELECT u.uuid, u.nom, u.prenom, COUNT(*) as active_loans
                            FROM users u
                            JOIN emprunts e ON u.id = e.user_id
                            JOIN exemplaires ex ON e.exemplaire_id = ex.id
                            WHERE e.date_retour_reel IS NULL AND ex.deleted_at IS NULL
                            GROUP BY u.id, u.uuid, u.nom, u.prenom
                            ORDER BY active_loans DESC
                            LIMIT 10");
    foreach ($rows3 as $r) {
        printf("user=%s %s active_loans=%d\n", $r['nom'], $r['prenom'], $r['active_loans']);
    }

    echo "\n=== Loan stats (getStats) ===\n";
    require_once __DIR__ . '/../models/Loan.php';
    $loanModel = new Loan();
    $stats = $loanModel->getStats();
    print_r($stats);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

exit(0);
