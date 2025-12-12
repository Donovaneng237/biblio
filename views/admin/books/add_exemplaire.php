<?php
$title = $title ?? 'Ajouter un Exemplaire - Papyrus IUC';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-plus-square"></i> Ajouter un Exemplaire</h1>
        <a href="/papyrus/public/index.php?page=admin-books&action=manage-exemplaires&book_id=<?= $book['id'] ?>" class="btn btn-secondary">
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

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-book"></i> Informations du Livre</h5>
                </div>
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-4">Titre:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($book['titre']) ?></dd>
                        
                        <dt class="col-sm-4">Auteur:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($book['auteur']) ?></dd>
                        
                        <dt class="col-sm-4">ISBN:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></dd>
                        
                        <dt class="col-sm-4">Catégorie:</dt>
                        <dd class="col-sm-8"><?= htmlspecialchars($book['categorie'] ?? 'N/A') ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-barcode"></i> Informations de l'Exemplaire</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="code_barre" class="form-label">Code-barre *</label>
                        <input type="text" class="form-control" id="code_barre" name="code_barre" 
                               value="<?= htmlspecialchars($_POST['code_barre'] ?? '') ?>" required>
                        <div class="form-text">Doit être unique pour chaque exemplaire</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="etat" class="form-label">État *</label>
                        <select class="form-select" id="etat" name="etat" required>
                            <option value="">Sélectionnez un état</option>
                            <?php
                            $etat_mappings = $etat_mappings ?? [];
                            $etatOptions = ['neuf', 'bon', 'abimé'];
                            foreach ($etatOptions as $opt):
                                $label = $etat_mappings[$opt]['label'] ?? ucfirst($opt);
                                $selected = (isset($_POST['etat']) && $_POST['etat'] == $opt) ? 'selected' : '';
                            ?>
                                <option value="<?= htmlspecialchars($opt) ?>" <?= $selected ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="localisation" class="form-label">Localisation</label>
                        <input type="text" class="form-control" id="localisation" name="localisation" 
                               value="<?= htmlspecialchars($_POST['localisation'] ?? '') ?>" placeholder="Ex: Rayon A, Étagère 3">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Informations supplémentaires sur l'exemplaire"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Ajouter l'Exemplaire
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php // Layout is included by renderView() ?>