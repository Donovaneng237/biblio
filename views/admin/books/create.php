<?php
$title = $title ?? 'Créer un Livre - Papyrus IUC';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-plus-circle"></i> Créer un Nouveau Livre</h1>
        <a href="/papyrus/public/index.php?page=admin-books" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour à la gestion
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
                        <input type="text" class="form-control" id="titre" name="titre" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="auteur" class="form-label">Auteur *</label>
                        <input type="text" class="form-control" id="auteur" name="auteur" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="isbn" class="form-label">ISBN</label>
                        <input type="text" class="form-control" id="isbn" name="isbn">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="category_id" class="form-label">Catégorie *</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="type_ressource" class="form-label">Type de Ressource *</label>
                        <select class="form-select" id="type_ressource" name="type_ressource" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="physique">Physique</option>
                            <option value="numerique">Numérique</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="annee_publication" class="form-label">Année de Publication</label>
                        <input type="number" class="form-control" id="annee_publication" name="annee_publication" min="1000" max="<?= date('Y') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4"></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="image_couverture" class="form-label">Image de Couverture</label>
                        <input type="file" class="form-control" id="image_couverture" name="image_couverture" accept="image/*">
                        <div class="form-text">Formats acceptés: JPG, PNG, GIF (max 2MB)</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="fichier_pdf" class="form-label">Fichier PDF (pour rapports)</label>
                        <input type="file" class="form-control" id="fichier_pdf" name="fichier_pdf" accept=".pdf">
                        <div class="form-text">Format PDF uniquement (max 50MB)</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="nombre_exemplaires" class="form-label">Nombre d'Exemplaires (pour livres physiques)</label>
                    <input type="number" class="form-control" id="nombre_exemplaires" name="nombre_exemplaires" min="0" value="1">
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Créer le Livre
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
    const exemplairesField = document.getElementById('nombre_exemplaires').closest('.mb-3');
    
    if (type === 'numerique') {
        pdfField.style.display = 'block';
        exemplairesField.style.display = 'none';
    } else if (type === 'physique') {
        pdfField.style.display = 'none';
        exemplairesField.style.display = 'block';
    } else {
        pdfField.style.display = 'none';
        exemplairesField.style.display = 'none';
    }
});

// Trigger change event on page load to set initial state
document.getElementById('type_ressource').dispatchEvent(new Event('change'));
</script>

<?php // Layout is included by renderView() ?>