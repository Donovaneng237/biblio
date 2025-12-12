<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Gestion des Utilisateurs - Liste des utilisateurs
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion des Utilisateurs</h1>
        <a href="/papyrus/public/index.php?page=admin-users&action=create" class="btn btn-primary">
            <ion-icon name="add"></ion-icon>
            Ajouter un utilisateur
        </a>
    </div>

    <!-- Filtres -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="page" value="admin-users">
                
                <div class="col-md-3">
                    <label for="role" class="form-label">Rôle</label>
                    <select name="role" id="role" class="form-select">
                        <option value="">Tous les rôles</option>
                        <option value="admin" <?= isset($filters['role']) && $filters['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="enseignant" <?= isset($filters['role']) && $filters['role'] === 'enseignant' ? 'selected' : '' ?>>Enseignant</option>
                        <option value="etudiant" <?= isset($filters['role']) && $filters['role'] === 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label for="search" class="form-label">Recherche</label>
                    <input type="text" name="search" id="search" class="form-control" 
                           placeholder="Nom, prénom, email, matricule..." 
                           value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                </div>
                
                <div class="col-md-3">
                    <label for="filiere" class="form-label">Filière/Département</label>
                    <input type="text" name="filiere" id="filiere" class="form-control" 
                           placeholder="Filière ou département..."
                           value="<?= htmlspecialchars($filters['filiere'] ?? '') ?>">
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <ion-icon name="search"></ion-icon>
                        Filtrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des utilisateurs -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="text-center py-5">
                    <ion-icon name="person-outline" style="font-size: 3rem; color: var(--text-gray);"></ion-icon>
                    <p class="mt-3">Aucun utilisateur trouvé.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Matricule/UUID</th>
                                <th>Nom complet</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Filière/Département</th>
                                <th>Date d'inscription</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars($user['uuid']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($user['nom'] . ' ' . $user['prenom']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'enseignant' ? 'warning' : 'primary') ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($user['filiere_departement'] ?? '-') ?></td>
                                    <td><?= date('d/m/Y', strtotime($user['date_inscription'])) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="/papyrus/public/index.php?page=admin-users&action=edit&id=<?= $user['id'] ?>" 
                                               class="btn btn-outline-primary" title="Modifier">
                                                <ion-icon name="pencil"></ion-icon>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="confirmDelete(<?= $user['id'] ?>)" title="Supprimer">
                                                <ion-icon name="trash"></ion-icon>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav aria-label="Pagination des utilisateurs">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i == $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" 
                                       href="/papyrus/public/index.php?page=admin-users&p=<?= $i ?>&role=<?= urlencode($filters['role'] ?? '') ?>&search=<?= urlencode($filters['search'] ?? '') ?>&filiere=<?= urlencode($filters['filiere'] ?? '') ?>">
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

<!-- Formulaire de suppression (caché) -->
<form id="deleteForm" method="POST" action="/papyrus/public/index.php?page=admin-users&action=delete">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
    <input type="hidden" name="user_id" id="deleteUserId">
</form>

<script>
    function confirmDelete(userId) {
        if (confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.')) {
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteForm').submit();
        }
    }
</script>