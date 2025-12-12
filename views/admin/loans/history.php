<?php
$title = $title ?? 'Historique des Emprunts - Papyrus IUC';
?>

<?php require_once __DIR__ . '/../../../models/Book.php';
$bookModel = new Book();
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-history"></i> Historique des Emprunts</h1>
        <a href="/papyrus/public/index.php?page=admin-loans" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour aux emprunts actifs
        </a>
    </div>

    <?php if (isset($flash_messages) && !empty($flash_messages)): ?>
        <?php foreach ($flash_messages as $fm): ?>
            <div class="alert alert-<?= htmlspecialchars($fm['type']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($fm['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter"></i> Filtres</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="page" value="admin-loans-history">
                
                <div class="col-md-3">
                    <label for="user_search" class="form-label">Utilisateur</label>
                    <input type="text" class="form-control" id="user_search" name="user_search" 
                           value="<?= htmlspecialchars($filters['user_search'] ?? '') ?>" placeholder="Nom, prénom ou matricule">
                </div>
                
                <div class="col-md-3">
                    <label for="book_search" class="form-label">Livre</label>
                    <input type="text" class="form-control" id="book_search" name="book_search" 
                           value="<?= htmlspecialchars($filters['book_search'] ?? '') ?>" placeholder="Titre ou auteur">
                </div>
                
                <div class="col-md-2">
                    <label for="date_from" class="form-label">Du</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" 
                           value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="date_to" class="form-label">Au</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" 
                           value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="status" class="form-label">Statut</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Tous</option>
                        <option value="returned" <?= (isset($filters['status']) && $filters['status'] == 'returned') ? 'selected' : '' ?>>Rendus à temps</option>
                        <option value="overdue_returned" <?= (isset($filters['status']) && $filters['status'] == 'overdue_returned') ? 'selected' : '' ?>>Rendus en retard</option>
                        <option value="lost" <?= (isset($filters['status']) && $filters['status'] == 'lost') ? 'selected' : '' ?>>Perdus</option>
                    </select>
                </div>
                
                <div class="col-12">
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrer
                        </button>
                        <a href="/papyrus/public/index.php?page=admin-loans-history" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Résultats -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list"></i> Historique des Emprunts</h5>
            <span class="badge bg-secondary"><?= $pagination['total_items'] ?> résultat(s)</span>
        </div>
        <div class="card-body">
            <?php if (empty($loans)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Aucun emprunt trouvé</h5>
                    <p class="text-muted">Aucun emprunt ne correspond aux critères de recherche.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Livre</th>
                                <th>Code-barre</th>
                                <th>Dates</th>
                                <th>Statut</th>
                                <th>Retard (jours)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($loan['nom'] . ' ' . $loan['prenom']) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($loan['uuid']) ?></small>
                                        <br>
                                        <span class="badge bg-secondary"><?= ucfirst($loan['role']) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($loan['titre']) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($loan['auteur']) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($loan['code_barre']) ?>
                                    </td>
                                    <td>
                                        <div><strong>Emprunt:</strong> <?= date('d/m/Y', strtotime($loan['date_emprunt'])) ?></div>
                                        <div><strong>Prévu:</strong> <?= date('d/m/Y', strtotime($loan['date_retour_prevue'])) ?></div>
                                        <?php if ($loan['date_retour_reel']): ?>
                                            <div><strong>Rendu:</strong> <?= date('d/m/Y', strtotime($loan['date_retour_reel'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusLabels = [
                                            'Perdu' => 'danger',
                                            'En cours' => 'primary',
                                            'Rendu à temps' => 'success',
                                            'Rendu en retard' => 'warning'
                                        ];
                                        ?>
                                        <span class="badge bg-<?= $statusLabels[$loan['statut_emprunt']] ?? 'secondary' ?>">
                                            <?= $loan['statut_emprunt'] ?>
                                        </span>
                                        <?php if ($bookModel->normalizeStatut($loan['exemplaire_statut'] ?? '') === 'perdu'): ?>
                                            <span class="badge bg-danger ms-1">Exemplaire perdu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($loan['jours_retard'] > 0): ?>
                                            <span class="text-danger"><?= $loan['jours_retard'] ?></span>
                                        <?php else: ?>
                                            <span class="text-success">0</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($pagination['current_page'] > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=admin-loans-history&p=<?= $pagination['current_page'] - 1 ?>&<?= http_build_query(array_filter($filters)) ?>">Précédent</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                                <li class="page-item <?= $i == $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=admin-loans-history&p=<?= $i ?>&<?= http_build_query(array_filter($filters)) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=admin-loans-history&p=<?= $pagination['current_page'] + 1 ?>&<?= http_build_query(array_filter($filters)) ?>">Suivant</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php // Layout is included by renderView() ?>