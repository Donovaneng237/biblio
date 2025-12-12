<?php
$title = $title ?? 'Modifier un Livre - Papyrus IUC';
ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-edit"></i> Modifier un Livre</h1>
        <a href="/papyrus/public/index.php?page=admin-books" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour à la gestion
        </a>
    </div>

    <?php if (isset($flash_messages) && !empty($flash_messages)): ?>
        <?php foreach ($flash_messages as $type => $messages): ?>
            <?php foreach ($messages as $message): ?>
                <div class="alert alert-<?= $type ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-book"></i> Informations du Livre</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="titre" class="form-label">Titre *</label>
                        <input type="text" class="form-control" id="titre" name="titre" value="<?= htmlspecialchars($book['titre'] ?? '') ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="auteur" class="form-label">Auteur *</label>
                <?php if (isset($flash_messages) && !empty($flash_messages)): ?>
                    <?php foreach ($flash_messages as $fm): ?>
                        <div class="alert alert-<?= htmlspecialchars($fm['type']) ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($fm['message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                    <div class="col-md-6 mb-3">
                        <label for="category_id" class="form-label">Catégorie *</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" <?= (isset($book) && $book['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($category['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="type_ressource" class="form-label">Type de Ressource *</label>
                        <select class="form-select" id="type_ressource" name="type_ressource" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="physique" <?= (isset($book) && $book['type_ressource'] == 'physique') ? 'selected' : '' ?>>Physique</option>
                            <option value="numerique" <?= (isset($book) && $book['type_ressource'] == 'numerique') ? 'selected' : '' ?>>Numérique</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="annee_publication" class="form-label">Année de Publication</label>
                        <input type="number" class="form-control" id="annee_publication" name="annee_publication" 
                               min="1000" max="<?= date('Y') ?>" value="<?= htmlspecialchars($book['annee_publication'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars($book['description'] ?? '') ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="image_couverture" class="form-label">Image de Couverture</label>
                        <input type="file" class="form-control" id="image_couverture" name="image_couverture" accept="image/*">
                        <div class="form-text">Formats acceptés: JPG, PNG, GIF (max 2MB)</div>
                        <?php if (!empty($book['image_couverture'])): ?>
                            <div class="mt-2">
                                <small class="text-muted">Image actuelle:</small>
                                <img src="/papyrus/public/assets/img/<?= htmlspecialchars($book['image_couverture']) ?>" 
                                     alt="Couverture actuelle" class="img-thumbnail mt-1" style="max-height: 100px;">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="fichier_pdf" class="form-label">Fichier PDF (pour rapports)</label>
                        <input type="file" class="form-control" id="fichier_pdf" name="fichier_pdf" accept=".pdf">
                        <div class="form-text">Format PDF uniquement (max 50MB)</div>
                        <?php if (!empty($book['fichier_pdf'])): ?>
                            <div class="mt-2">
                                <small class="text-muted">PDF actuel:</small>
                                <a href="/papyrus/public/uploads/<?= htmlspecialchars($book['fichier_pdf']) ?>" target="_blank" class="d-block mt-1">
                                    <i class="fas fa-file-pdf"></i> Voir le PDF actuel
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Mettre à Jour le Livre
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('type_ressource').addEventListener('change', function() {
    const type = this.value;
    const pdfField = document.getElementById('fichier_pdf').closest('.col-md-6');
    
    if (type === 'numerique') {
        pdfField.style.display = 'block';
    } else if (type === 'physique') {
        pdfField.style.display = 'block';
    } else {
        pdfField.style.display = 'none';
    }
});

// Trigger change event on page load to set initial state
document.getElementById('type_ressource').dispatchEvent(new Event('change'));
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>