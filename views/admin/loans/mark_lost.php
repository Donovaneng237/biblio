<?php
$title = $title ?? 'Marquer comme Perdu - Papyrus IUC';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-exclamation-triangle"></i> Marquer un Exemplaire comme Perdu</h1>
        <a href="/papyrus/public/index.php?page=admin-loans" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour aux emprunts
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
            <h5 class="mb-0"><i class="fas fa-barcode"></i> Informations de l'Exemplaire</h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                
                <div class="mb-3">
                    <label for="code_barre_exemplaire" class="form-label">Code-barre de l'Exemplaire *</label>
                    <input type="text" class="form-control" id="code_barre_exemplaire" name="code_barre_exemplaire" 
                           value="<?= htmlspecialchars($_POST['code_barre_exemplaire'] ?? '') ?>" required autofocus>
                    <div class="form-text">Scannez ou entrez le code-barre de l'exemplaire perdu</div>
                </div>
                
                <div class="mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                              placeholder="Détails sur la perte (facultatif)"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>
                
                <div class="alert alert-warning">
                    <h6><i class="fas fa-info-circle"></i> Important</h6>
                    <p class="mb-0">Cette action marquera l'exemplaire comme perdu de manière permanente. L'utilisateur ayant emprunté cet exemplaire pourra être sanctionné selon les règles de l'établissement.</p>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-exclamation-triangle"></i> Marquer comme Perdu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Focus on the barcode field when the page loads
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('code_barre_exemplaire').focus();
});

// Allow scanning to submit the form
document.getElementById('code_barre_exemplaire').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.querySelector('form').submit();
    }
});
</script>

<?php // renderView() includes the layout when required ?>