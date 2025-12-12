<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Gestion des Livres - Liste des livres
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion du Catalogue</h1>
        <a href="/papyrus/public/index.php?page=admin-books&action=create" class="btn btn-primary">
            <ion-icon name="add"></ion-icon>
            Ajouter un livre
        </a>
    </div>

    <!-- Filtres -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="page" value="admin-books">
                
                <div class="col-md-3">
                    <label for="search" class="form-label">Recherche</label>
                    <input type="text" name="search" id="search" class="form-control" 
                           placeholder="Titre, auteur, ISBN..." 
                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="type" class="form-label">Type</label>
                    <select name="type" id="type" class="form-select">
                        <option value="">Tous les types</option>
                        <option value="physique" <?= isset($_GET['type']) && $_GET['type'] === 'physique' ? 'selected' : '' ?>>Physique</option>
                        <option value="numerique" <?= isset($_GET['type']) && $_GET['type'] === 'numerique' ? 'selected' : '' ?>>Numérique</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="category" class="form-label">Catégorie</label>
                    <select name="category" id="category" class="form-select">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" <?= isset($_GET['category']) && $_GET['category'] == $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <ion-icon name="search"></ion-icon>
                        Filtrer
                    </button>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <a href="/papyrus/public/index.php?page=admin-books" class="btn btn-outline-secondary w-100">
                        <ion-icon name="refresh"></ion-icon>
                        Réinitialiser
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des livres -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($books)): ?>
                <div class="text-center py-5">
                    <ion-icon name="book-outline" style="font-size: 3rem; color: var(--text-gray);"></ion-icon>
                    <p class="mt-3">Aucun livre trouvé.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Couverture</th>
                                <th>Titre</th>
                                <th>Auteur</th>
                                <th>Type</th>
                                <th>Catégorie</th>
                                <th>Exemplaires</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($book['image_couverture'])): ?>
                                            <img src="/papyrus/public/uploads/covers/<?= htmlspecialchars($book['image_couverture']) ?>" 
                                                 alt="Couverture" class="img-thumbnail" style="width: 50px; height: 70px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 70px;">
                                                <ion-icon name="book" style="font-size: 1.5rem; color: var(--text-gray);"></ion-icon>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($book['titre']) ?></div>
                                        <small class="text-muted">ISBN: <?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($book['auteur']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $book['type_ressource'] === 'physique' ? 'primary' : 'success' ?>">
                                            <?= $book['type_ressource'] === 'physique' ? 'Physique' : 'Numérique' ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($book['categorie'] ?? 'Non catégorisé') ?></td>
                                    <td>
                                        <?php if ($book['type_ressource'] === 'physique'): ?>
                                            <span class="badge bg-info">
                                                <?= $book['total_exemplaires'] ?> total
                                            </span>
                                            <span class="badge bg-success">
                                                <?= $book['exemplaires_disponibles'] ?> dispo
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="/papyrus/public/index.php?page=admin-books&action=edit&id=<?= $book['id'] ?>" 
                                               class="btn btn-outline-primary" title="Modifier">
                                                <ion-icon name="pencil"></ion-icon>
                                            </a>
                                            <?php if ($book['type_ressource'] === 'physique'): ?>
                                                <a href="/papyrus/public/index.php?page=admin-books&action=manage-exemplaires&id=<?= $book['id'] ?>" 
                                                   class="btn btn-outline-info" title="Gérer les exemplaires">
                                                    <ion-icon name="copy"></ion-icon>
                                                </a>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="confirmDelete(<?= $book['id'] ?>)" title="Supprimer">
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
                    <nav aria-label="Pagination des livres">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i == $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" 
                                       href="/papyrus/public/index.php?page=admin-books&p=<?= $i ?>&search=<?= urlencode($_GET['search'] ?? '') ?>&type=<?= urlencode($_GET['type'] ?? '') ?>&category=<?= urlencode($_GET['category'] ?? '') ?>">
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
<form id="deleteForm" method="POST" action="/papyrus/public/index.php?page=admin-books&action=delete">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
    <input type="hidden" name="book_id" id="deleteBookId">
</form>

<script>
    function confirmDelete(bookId) {
        if (confirm('Êtes-vous sûr de vouloir supprimer ce livre ? Cette action est irréversible.')) {
            document.getElementById('deleteBookId').value = bookId;
            document.getElementById('deleteForm').submit();
        }
    }
</script>