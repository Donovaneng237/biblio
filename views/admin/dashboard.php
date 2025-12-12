<?php
$title = $title ?? 'Tableau de Bord - Papyrus IUC';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-tachometer-alt"></i> Tableau de Bord Administrateur</h1>
        <div>
            <button class="btn btn-outline-primary" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Actualiser
            </button>
        </div>
    </div>

    <?php if (isset($flash_messages) && !empty($flash_messages)): ?>
        <?php foreach ($flash_messages as $fm): ?>
            <div class="alert alert-<?= htmlspecialchars($fm['type']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($fm['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Statistiques rapides -->
    <div class="row">
        <div class="col-md-3 mb-4">
            <div class="card border-primary">
                <div class="card-body text-center">
                    <h3 class="card-title text-primary"><?= $stats['total_books'] ?? 0 ?></h3>
                    <p class="card-text">Livres</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-success">
                <div class="card-body text-center">
                    <h3 class="card-title text-success"><?= $stats['total_users'] ?? 0 ?></h3>
                    <p class="card-text">Utilisateurs</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-info">
                <div class="card-body text-center">
                    <h3 class="card-title text-info"><?= $stats['active_loans'] ?? 0 ?></h3>
                    <p class="card-text">Emprunts Actifs</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-4">
            <div class="card border-warning">
                <div class="card-body text-center">
                    <h3 class="card-title text-warning"><?= $stats['overdue_loans'] ?? 0 ?></h3>
                    <p class="card-text">Emprunts en Retard</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-bolt"></i> Actions Rapides</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="/papyrus/public/index.php?page=admin-books&action=create" class="btn btn-outline-primary">
                            <i class="fas fa-plus-circle"></i> Ajouter un Livre
                        </a>
                        <a href="/papyrus/public/index.php?page=admin-users&action=create" class="btn btn-outline-secondary">
                            <i class="fas fa-user-plus"></i> Créer un Utilisateur
                        </a>
                        <a href="/papyrus/public/index.php?page=admin-loans&action=validate" class="btn btn-outline-success">
                            <i class="fas fa-check-circle"></i> Valider un Emprunt
                        </a>
                        <a href="/papyrus/public/index.php?page=admin-loans&action=return" class="btn btn-outline-info">
                            <i class="fas fa-undo"></i> Valider un Retour
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Alertes</h5>
                </div>
                <div class="card-body">
                    <?php if (($stats['overdue_loans'] ?? 0) > 0): ?>
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-clock"></i> Emprunts en Retard</h6>
                            <p class="mb-0">Il y a <?= $stats['overdue_loans'] ?> emprunt(s) en retard. Pensez à envoyer des rappels.</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (($stats['lost_books'] ?? 0) > 0): ?>
                        <div class="alert alert-danger">
                            <h6><i class="fas fa-book-dead"></i> Livres Perdus</h6>
                            <p class="mb-0"><?= $stats['lost_books'] ?> livre(s) ont été signalés comme perdus.</p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (empty($stats)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-info-circle fa-2x text-muted mb-2"></i>
                            <p class="mb-0 text-muted">Aucune donnée statistique disponible pour le moment.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Activité récente -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Activité Récente</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($recent_activity) && !empty($recent_activity)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Action</th>
                                        <th>Utilisateur</th>
                                        <th>Détails</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_activity as $activity): ?>
                                        <tr>
                                            <td><?= date('d/m/Y H:i', strtotime($activity['created_at'])) ?></td>
                                            <td><?= htmlspecialchars($activity['action']) ?></td>
                                            <td><?= htmlspecialchars($activity['user_name'] ?? 'Inconnu') ?></td>
                                            <td><?= htmlspecialchars($activity['details'] ?? '') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="mb-0 text-muted">Aucune activité récente à afficher.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php // renderView() will include the layout and wrap this view. ?>