<?php
$title = $title ?? 'Mon Profil - Papyrus IUC';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-user"></i> Mon Profil</h1>
        <a href="/papyrus/public/index.php?page=catalog" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour au catalogue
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

    <div class="row">
        <!-- Informations personnelles -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Informations Personnelles</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/papyrus/public/index.php?page=profile&action=update">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        
                        <div class="mb-3">
                            <label for="nom" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" 
                                   value="<?= htmlspecialchars($user['nom'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="prenom" class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom" name="prenom" 
                                   value="<?= htmlspecialchars($user['prenom'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
                            <div class="form-text">L'email ne peut pas être modifié</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Matricule/UUID</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['uuid'] ?? '') ?>" disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rôle</label>
                            <input type="text" class="form-control" value="<?= ucfirst(htmlspecialchars($user['role'] ?? '')) ?>" disabled>
                        </div>
                        
                        <?php if (in_array($user['role'], ['etudiant', 'enseignant'])): ?>
                            <div class="mb-3">
                                <label class="form-label">Filière/Département</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($user['filiere_departement'] ?? '') ?>" disabled>
                            </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Mettre à Jour
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Options de sécurité -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-shield-alt"></i> Sécurité</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="/papyrus/public/index.php?page=change-password" class="btn btn-outline-primary">
                            <i class="fas fa-key"></i> Changer le mot de passe
                        </a>
                    </div>
                </div>
            </div>

            <?php if (isset($user_stats) && in_array($user['role'], ['etudiant', 'enseignant'])): ?>
                <!-- Statistiques d'emprunt -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Statistiques d'Emprunt</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($user_stats['overdue_info']['has_overdue']): ?>
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-exclamation-triangle"></i> Emprunts en retard</h6>
                                <p class="mb-0">Vous avez actuellement <strong><?= $user_stats['overdue_info']['overdue_count'] ?></strong> emprunt(s) en retard.</p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="border rounded p-3">
                                    <div class="h4 mb-0"><?= $user_stats['loan_history']['pagination']['total_items'] ?? 0 ?></div>
                                    <div class="text-muted small">Total emprunts</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-3">
                                    <div class="h4 mb-0"><?= $user_stats['loan_history']['active_loans_count'] ?? 0 ?></div>
                                    <div class="text-muted small">Actuellement empruntés</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php // Content is rendered by renderView(); do not include layout here ?>