<?php
$title = $title ?? 'Gérer les Exemplaires - Papyrus IUC';
// Normalize $book to array to support either array or object passed from controller
$book = is_array($book) ? $book : (is_object($book) ? get_object_vars($book) : []);
ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-archive"></i> Gestion des Exemplaires</h1>
        <div>
            <a href="/papyrus/public/index.php?page=admin-books&action=add-exemplaire&book_id=<?= htmlspecialchars($book['id'] ?? '') ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter un Exemplaire
            </a>
            <a href="/papyrus/public/index.php?page=admin-books" class="btn btn-secondary ms-2">
                <i class="fas fa-arrow-left"></i> Retour à la gestion
            </a>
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

    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-book"></i> Informations du Livre</h5>
        </div>
        <div class="card-body">
            <dl class="row">
                <dt class="col-sm-2">Titre:</dt>
                <dd class="col-sm-10"><?= htmlspecialchars($book['titre']) ?></dd>
                
                <dt class="col-sm-2">Auteur:</dt>
                <dd class="col-sm-10"><?= htmlspecialchars($book['auteur']) ?></dd>
                
                <dt class="col-sm-2">ISBN:</dt>
                <dd class="col-sm-10"><?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></dd>
                
                <dt class="col-sm-2">Catégorie:</dt>
                <dd class="col-sm-10"><?= htmlspecialchars($book['categorie'] ?? 'N/A') ?></dd>
                
                <dt class="col-sm-2">Type:</dt>
                <dd class="col-sm-10">
                    <span class="badge bg-<?= $book['type_ressource'] === 'physique' ? 'primary' : 'info' ?>">
                        <?= ucfirst($book['type_ressource']) ?>
                    </span>
                </dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list"></i> Liste des Exemplaires</h5>
            <span class="badge bg-secondary"><?= count($exemplaires) ?> exemplaire(s)</span>
        </div>
        <div class="card-body">
            <?php if (empty($exemplaires)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Aucun exemplaire disponible</h5>
                    <p class="text-muted">Commencez par ajouter un exemplaire pour ce livre.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Code-barre</th>
                                <th>État</th>
                                <th>Statut</th>
                                <th>Localisation</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($exemplaires as $exemplaire): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($exemplaire['code_barre']) ?></strong>
                                        <?php if (!empty($exemplaire['notes'])): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($exemplaire['notes']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $etat_mappings = $etat_mappings ?? [];
                                        $etatKey = strtolower(trim($exemplaire['etat'] ?? ''));
                                        $etatConfig = $etat_mappings[$etatKey] ?? null;
                                        $etatClass = $etatConfig['class'] ?? 'secondary';
                                        $etatLabel = $etatConfig['label'] ?? ($exemplaire['etat'] ?? 'N/A');
                                        ?>
                                        <span class="badge bg-<?= $etatClass ?>">
                                            <?= htmlspecialchars($etatLabel) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $statut_mappings = $statut_mappings ?? [];
                                        $statutKey = strtolower(trim($exemplaire['statut'] ?? ''));
                                        $statutConfig = $statut_mappings[$statutKey] ?? null;
                                        $statutClass = $statutConfig['class'] ?? 'secondary';
                                        $statutLabel = $statutConfig['label'] ?? ($exemplaire['statut'] ?? 'N/A');
                                        ?>
                                        <span class="badge bg-<?= $statutClass ?>">
                                            <?= htmlspecialchars($statutLabel) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= !empty($exemplaire['localisation']) ? htmlspecialchars($exemplaire['localisation']) : '<span class="text-muted">Non spécifiée</span>' ?>
                                    </td>
                                        <td>
                                            <?php $isDeleted = !empty($exemplaire['deleted_at']); ?>
                                            <?php if ($isDeleted): ?>
                                                <span class="badge bg-dark">Supprimé</span>
                                                <form method="POST" action="/papyrus/public/index.php?page=admin-books&action=restore-exemplaire" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                                    <input type="hidden" name="exemplaire_id" value="<?= $exemplaire['id'] ?>">
                                                    <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-success ms-1"><i class="fas fa-undo"></i> Restaurer</button>
                                                </form>
                                            <?php elseif ($statutKey === 'disponible'): ?>
                                                <button class="btn btn-sm btn-outline-danger" 
                                                        onclick="confirmDelete('<?= $exemplaire['id'] ?>', '<?= htmlspecialchars($exemplaire['code_barre']) ?>')">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">Non modifiable</span>
                                            <?php endif; ?>
                                        </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmer la suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer l'exemplaire <strong id="exemplaireCode"></strong> ?</p>
                <p class="text-warning"><small>Cette action marque l'exemplaire comme supprimé (soft-delete). Il est restaurable via la gestion des exemplaires.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <form id="deleteForm" method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input type="hidden" name="exemplaire_id" id="exemplaireId">
                    <input type="hidden" name="book_id" value="<?= htmlspecialchars($book['id'] ?? '') ?>">
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, code) {
    document.getElementById('exemplaireId').value = id;
    document.getElementById('exemplaireCode').textContent = code;
    document.getElementById('deleteForm').action = '/papyrus/public/index.php?page=admin-books&action=delete-exemplaire&book_id=<?= htmlspecialchars($book['id'] ?? '') ?>';
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php // Layout is included by renderView() ?>