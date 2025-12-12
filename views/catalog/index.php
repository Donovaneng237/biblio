<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Catalog Index - Catalogue hybride pour étudiants/enseignants
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>

<!-- Header de page avec recherche -->
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">Catalogue Bibliothèque</h1>
            <p class="page-subtitle">Découvrez nos ressources physiques et numériques</p>
        </div>
        <div class="user-stats" style="text-align: right;">
            <?php if (!empty($user_stats)): ?>
                <div class="text-white">
                    <div style="font-size: 0.9rem; opacity: 0.9;">
                        Emprunts actifs: <?= $user_stats['active_loans'] ?>/<?= $user_stats['max_loans'] ?>
                    </div>
                    <?php if (!$user_stats['can_borrow']): ?>
                        <div class="text-warning text-sm">
                            <ion-icon name="warning"></ion-icon>
                            Limite d'emprunts atteinte
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Barre de recherche principale -->
<div class="search-container">
    <div style="position: relative;">
        <input
            type="text"
            class="search-input"
            placeholder="Rechercher un livre, un auteur, une catégorie..."
            data-search="live"
            data-endpoint="search"
            id="catalog-search"
            value="<?= htmlspecialchars($filters['search'] ?? '') ?>"
        >
        <ion-icon name="search" class="search-icon"></ion-icon>
        <div class="search-results" id="search-results" style="display: none;"></div>
    </div>
</div>

<!-- Filtres -->
<div class="filters-container">
    <form method="GET" action="/papyrus/public/index.php" id="catalog-filters" class="filters-row">
        <input type="hidden" name="page" value="catalog">

        <!-- Filtre par catégorie -->
        <div class="filter-group">
            <label for="category" class="form-label">Catégorie</label>
            <select name="category" id="category" class="form-control form-select" data-auto-submit>
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>"
                            <?= ($filters['category_id'] == $category['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Filtre par type -->
        <div class="filter-group">
            <label for="type" class="form-label">Type de ressource</label>
            <select name="type" id="type" class="form-control form-select" data-auto-submit>
                <option value="">Tous les types</option>
                <option value="physique" <?= ($filters['type'] === 'physique') ? 'selected' : '' ?>>
                    📚 Livres physiques
                </option>
                <option value="numerique" <?= ($filters['type'] === 'numerique') ? 'selected' : '' ?>>
                    💻 Ressources numériques
                </option>
            </select>
        </div>

        <!-- Filtre par disponibilité -->
        <div class="filter-group">
            <label for="availability" class="form-label">Disponibilité</label>
            <select name="availability" id="availability" class="form-control form-select" data-auto-submit>
                <option value="">Toutes</option>
                <option value="available" <?= (($_GET['availability'] ?? '') === 'available') ? 'selected' : '' ?>>
                    ✅ Disponible maintenant
                </option>
                <option value="unavailable" <?= (($_GET['availability'] ?? '') === 'unavailable') ? 'selected' : '' ?>>
                    ❌ Non disponible
                </option>
            </select>
        </div>

        <!-- Actions filtres -->
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <ion-icon name="search"></ion-icon>
                Rechercher
            </button>
            <a href="/papyrus/public/index.php?page=catalog" class="btn btn-ghost">
                <ion-icon name="refresh"></ion-icon>
                Réinitialiser
            </a>
        </div>
    </form>
</div>

<!-- Résultats et pagination -->
<div class="d-flex justify-content-between align-items-center mb-md">
    <div class="text-secondary">
        <?php if (!empty($books)): ?>
            Affichage de <?= count($books) ?> résultat(s)
            <?php if ($pagination['total_items'] > 0): ?>
                sur <?= number_format($pagination['total_items']) ?> livre(s)
            <?php endif; ?>
        <?php else: ?>
            Aucun livre trouvé
        <?php endif; ?>
    </div>

    <!-- Vue grille/liste (future feature) -->
    <div class="view-toggles">
        <button class="btn btn-ghost btn-sm active" data-view="grid" title="Vue grille">
            <ion-icon name="grid"></ion-icon>
        </button>
        <button class="btn btn-ghost btn-sm" data-view="list" title="Vue liste">
            <ion-icon name="list"></ion-icon>
        </button>
    </div>
</div>

<!-- Grille des livres -->
<?php if (!empty($books)): ?>
    <div class="catalog-grid fade-in" id="catalog-grid">
        <?php foreach ($books as $book): ?>
            <div class="book-card" data-book-id="<?= $book['id'] ?>" onclick="viewBook(<?= $book['id'] ?>)">
                <!-- Couverture du livre -->
                <div class="book-cover">
                    <?php if (!empty($book['image_couverture']) && $book['image_couverture'] !== 'default-book.jpg'): ?>
                        <img src="/papyrus/public/assets/img/<?= htmlspecialchars($book['image_couverture']) ?>"
                             alt="Couverture de <?= htmlspecialchars($book['titre']) ?>"
                             loading="lazy">
                    <?php else: ?>
                        <ion-icon name="book" class="book-cover-placeholder"></ion-icon>
                    <?php endif; ?>

                    <!-- Badge type de ressource -->
                    <div class="book-type-badge <?= $book['type_ressource'] ?>">
                        <?php
                        switch ($book['type_ressource']) {
                            case 'physique':
                                echo '📚 Physique';
                                break;
                            case 'numerique':
                                echo '💻 Numérique';
                                break;
                            default:
                                echo '❌ Indisponible';
                        }
                        ?>
                    </div>
                </div>

                <!-- Informations du livre -->
                <div class="book-info">
                    <h3 class="book-title"><?= htmlspecialchars($book['titre']) ?></h3>
                    <p class="book-author">par <?= htmlspecialchars($book['auteur']) ?></p>

                    <div class="book-category"><?= htmlspecialchars($book['categorie']) ?></div>

                    <!-- Disponibilité -->
                    <div class="book-availability">
                        <?php if ($book['type_ressource'] === 'physique'): ?>
                            <div class="availability-dot <?= $book['exemplaires_disponibles'] > 0 ? 'available' : 'unavailable' ?>"></div>
                            <?php if ($book['exemplaires_disponibles'] > 0): ?>
                                <?= $book['exemplaires_disponibles'] ?> exemplaire(s) disponible(s)
                            <?php else: ?>
                                Tous les exemplaires sont empruntés
                            <?php endif; ?>
                        <?php elseif ($book['type_ressource'] === 'numerique'): ?>
                            <div class="availability-dot available"></div>
                            Téléchargement disponible
                        <?php else: ?>
                            <div class="availability-dot unavailable"></div>
                            Non disponible
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div class="book-actions">
                        <?php if ($book['type_ressource'] === 'physique' && $book['exemplaires_disponibles'] > 0): ?>
                            <button class="btn btn-success btn-sm" onclick="event.stopPropagation(); requestLoan(<?= $book['id'] ?>)">
                                <ion-icon name="checkmark-circle"></ion-icon>
                                Voir Disponibilité
                            </button>
                        <?php elseif ($book['type_ressource'] === 'numerique'): ?>
                            <a href="/papyrus/public/index.php?page=catalog&action=download&id=<?= $book['id'] ?>"
                               class="btn btn-primary btn-sm"
                               onclick="event.stopPropagation(); trackDownload(<?= $book['id'] ?>)">
                                <ion-icon name="download"></ion-icon>
                                Télécharger
                            </a>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm" disabled>
                                <ion-icon name="ban"></ion-icon>
                                Non disponible
                            </button>
                        <?php endif; ?>

                        <button class="btn btn-ghost btn-sm" onclick="event.stopPropagation(); viewBook(<?= $book['id'] ?>)">
                            <ion-icon name="eye"></ion-icon>
                            Détails
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pagination['total_pages'] > 1): ?>
        <div class="pagination">
            <?php if ($pagination['current_page'] > 1): ?>
                <a href="?page=catalog&<?= http_build_query(array_merge($filters, ['p' => $pagination['current_page'] - 1])) ?>"
                   class="pagination-item">
                    <ion-icon name="chevron-back"></ion-icon>
                </a>
            <?php endif; ?>

            <?php
            $start = max(1, $pagination['current_page'] - 2);
            $end = min($pagination['total_pages'], $pagination['current_page'] + 2);

            for ($i = $start; $i <= $end; $i++):
            ?>
                <a href="?page=catalog&<?= http_build_query(array_merge($filters, ['p' => $i])) ?>"
                   class="pagination-item <?= ($i === $pagination['current_page']) ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                <a href="?page=catalog&<?= http_build_query(array_merge($filters, ['p' => $pagination['current_page'] + 1])) ?>"
                   class="pagination-item">
                    <ion-icon name="chevron-forward"></ion-icon>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- État vide -->
    <div class="empty-state" style="text-align: center; padding: 4rem 2rem;">
        <ion-icon name="library-outline" style="font-size: 4rem; color: var(--text-gray); margin-bottom: 1rem;"></ion-icon>
        <h3 style="color: var(--dark-gray); margin-bottom: 1rem;">Aucun livre trouvé</h3>
        <p style="color: var(--text-gray); margin-bottom: 2rem;">
            <?php if (!empty($filters['search'])): ?>
                Aucun résultat pour "<?= htmlspecialchars($filters['search']) ?>".<br>
                Essayez avec d'autres mots-clés ou modifiez vos filtres.
            <?php else: ?>
                Le catalogue semble être vide pour le moment.<br>
                Vérifiez vos filtres ou contactez l'administrateur.
            <?php endif; ?>
        </p>
        <div>
            <?php if (!empty($filters['search']) || !empty($filters['category_id']) || !empty($filters['type'])): ?>
                <a href="/papyrus/public/index.php?page=catalog" class="btn btn-primary">
                    <ion-icon name="refresh"></ion-icon>
                    Voir tous les livres
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Modal de détails de livre -->
<div class="modal-overlay" id="book-details-modal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Détails du livre</h3>
            <button class="modal-close" data-modal-close>
                <ion-icon name="close"></ion-icon>
            </button>
        </div>
        <div class="modal-body" id="book-details-content">
            <!-- Contenu chargé dynamiquement -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" data-modal-close>Fermer</button>
        </div>
    </div>
</div>

<!-- Scripts spécifiques au catalogue -->
<script>
// Configuration
const CATALOG_CONFIG = {
    searchDelay: 300,
    currentFilters: <?= json_encode($filters) ?>,
    userCanBorrow: <?= json_encode($user_stats['can_borrow'] ?? true) ?>
};

// Recherche en temps réel
document.getElementById('catalog-search').addEventListener('input', function(e) {
    const query = e.target.value.trim();

    if (query.length >= 2) {
        PAPYRUS.debounce('catalog-search', () => {
            searchBooks(query);
        }, CATALOG_CONFIG.searchDelay);
    }
});

// Rechercher des livres
async function searchBooks(query) {
    if (query.length < 2) return;

    try {
        const response = await PAPYRUS.apiCall('search', { q: query });
        displaySearchResults(response.results || []);
    } catch (error) {
        console.error('Search error:', error);
    }
}

// Afficher les résultats de recherche
function displaySearchResults(results) {
    const container = document.getElementById('search-results');

    if (results.length === 0) {
        container.innerHTML = '<div class="search-no-results">Aucun résultat trouvé</div>';
    } else {
        container.innerHTML = results.map(book => `
            <div class="search-result-item" onclick="viewBook(${book.id})">
                <div class="search-result-title">${escapeHtml(book.titre)}</div>
                <div class="search-result-subtitle">${escapeHtml(book.auteur)}</div>
                <div class="search-result-category">${escapeHtml(book.categorie)}</div>
            </div>
        `).join('');
    }

    container.style.display = 'block';
}

// Voir les détails d'un livre
function viewBook(bookId) {
    window.location.href = `/papyrus/public/index.php?page=catalog&action=view&id=${bookId}`;
}

// Demander un emprunt (redirection vers admin)
function requestLoan(bookId) {
    if (!CATALOG_CONFIG.userCanBorrow) {
        alert('Vous avez atteint la limite d\'emprunts autorisée.');
        return;
    }

    // Message d'information
    const message = `Pour emprunter ce livre, présentez-vous à la bibliothèque avec votre carte d'étudiant/enseignant.

L'administrateur validera votre emprunt en scannant votre matricule et le code-barre du livre.

Durée d'emprunt: 14 jours (prolongeable une fois)`;

    alert(message);
}

// Tracker les téléchargements
function trackDownload(bookId) {
    // Analytics ou tracking
    console.log('Download tracked:', bookId);

    // Optionnel: confirmation
    return confirm('Êtes-vous sûr de vouloir télécharger ce document ?');
}

// Toggle vue grille/liste
document.querySelectorAll('[data-view]').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('[data-view]').forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        const view = this.dataset.view;
        const grid = document.getElementById('catalog-grid');

        if (view === 'list') {
            grid.style.display = 'block';
            grid.style.gridTemplateColumns = '1fr';
            // Future: implémenter vue liste
        } else {
            grid.style.display = 'grid';
            grid.style.gridTemplateColumns = '';
        }

        localStorage.setItem('catalog_view', view);
    });
});

// Restaurer la vue sauvegardée
document.addEventListener('DOMContentLoaded', function() {
    const savedView = localStorage.getItem('catalog_view');
    if (savedView) {
        const btn = document.querySelector(`[data-view="${savedView}"]`);
        if (btn) btn.click();
    }
});

// Utilitaire d'échappement HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Fermer les résultats de recherche en cliquant dehors
document.addEventListener('click', function(e) {
    const searchContainer = document.querySelector('.search-container');
    const searchResults = document.getElementById('search-results');

    if (!searchContainer.contains(e.target)) {
        searchResults.style.display = 'none';
    }
});

// Animations au scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.animationDelay = Math.random() * 0.3 + 's';
            entry.target.classList.add('slide-up');
        }
    });
}, observerOptions);

document.querySelectorAll('.book-card').forEach(card => {
    observer.observe(card);
});
</script>

<!-- CSS pour les animations -->
<style>
.book-card {
    cursor: pointer;
    transition: all 0.3s ease;
}

.book-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
}

.search-result-item {
    padding: 1rem;
    border-bottom: 1px solid var(--border-gray);
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.search-result-item:hover {
    background-color: var(--light-blue);
}

.search-result-item:last-child {
    border-bottom: none;
}

.search-no-results {
    padding: 1rem;
    text-align: center;
    color: var(--text-gray);
}

.view-toggles button.active {
    background-color: var(--primary-blue);
    color: var(--white);
}

@keyframes slide-up {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.slide-up {
    animation: slide-up 0.6s ease-out forwards;
}
</style>
