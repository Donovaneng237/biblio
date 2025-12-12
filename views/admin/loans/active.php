<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Gestion des Emprunts - Liste des emprunts actifs
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Emprunts Actifs</h1>
        <div class="btn-group">
            <a href="/papyrus/public/index.php?page=admin-loans&action=validate" class="btn btn-primary">
                <ion-icon name="checkmark-circle"></ion-icon>
                Valider un emprunt
            </a>
            <a href="/papyrus/public/index.php?page=admin-loans&action=return" class="btn btn-success">
                <ion-icon name="return-down-back"></ion-icon>
                Valider un retour
            </a>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="page" value="admin-loans">
                
                <div class="col-md-4">
                    <label for="user_search" class="form-label">Recherche utilisateur</label>
                    <input type="text" name="user_search" id="user_search" class="form-control" 
                           placeholder="Nom, prénom, matricule..." 
                           value="<?= htmlspecialchars($filters['user_search'] ?? '') ?>">
                </div>
                
                <div class="col-md-4">
                    <label for="book_search" class="form-label">Recherche livre</label>
                    <input type="text" name="book_search" id="book_search" class="form-control" 
                           placeholder="Titre, auteur, ISBN..." 
                           value="<?= htmlspecialchars($filters['book_search'] ?? '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="status" class="form-label">Statut</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Tous</option>
                        <option value="overdue" <?= isset($filters['status']) && $filters['status'] === 'overdue' ? 'selected' : '' ?>>En retard</option>
                        <option value="due_soon" <?= isset($filters['status']) && $filters['status'] === 'due_soon' ? 'selected' : '' ?>>À rendre bientôt</option>
                        <option value="normal" <?= isset($filters['status']) && $filters['status'] === 'normal' ? 'selected' : '' ?>>Normal</option>
                    </select>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <ion-icon name="filter"></ion-icon>
                        Filtrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des emprunts -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($loans)): ?>
                <div class="text-center py-5">
                    <ion-icon name="time-outline" style="font-size: 3rem; color: var(--text-gray);"></ion-icon>
                    <p class="mt-3">Aucun emprunt actif trouvé.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Livre</th>
                                <th>Date d'emprunt</th>
                                <th>Date de retour prévue</th>
                                <th>Jours restants</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $loan): ?>
                                <tr>
                                    <td>
                                        <div><?= htmlspecialchars($loan['user_nom'] . ' ' . $loan['user_prenom']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($loan['user_uuid']) ?></small>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($loan['livre_titre']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($loan['livre_auteur']) ?></small>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($loan['date_emprunt'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($loan['date_retour_prevue'])) ?></td>
                                    <td>
                                        <?php 
                                        $daysLeft = (strtotime($loan['date_retour_prevue']) - time()) / (60 * 60 * 24);
                                        echo round($daysLeft);
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($loan['en_retard']): ?>
                                            <span class="badge bg-danger">En retard</span>
                                        <?php elseif ($loan['retour_bientot']): ?>
                                            <span class="badge bg-warning">À rendre bientôt</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Normal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="/papyrus/public/index.php?page=admin-loans&action=extend&id=<?= $loan['id'] ?>" 
                                               class="btn btn-outline-primary" title="Prolonger">
                                                <ion-icon name="time"></ion-icon>
                                            </a>
                                            <a href="/papyrus/public/index.php?page=admin-loans&action=return&id=<?= $loan['id'] ?>" 
                                               class="btn btn-outline-success" title="Valider le retour">
                                                <ion-icon name="return-down-back"></ion-icon>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Pagination des emprunts">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i == $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" 
                                       href="/papyrus/public/index.php?page=admin-loans&p=<?= $i ?>&user_search=<?= urlencode($filters['user_search'] ?? '') ?>&book_search=<?= urlencode($filters['book_search'] ?? '') ?>&status=<?= urlencode($filters['status'] ?? '') ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>