<?php
$title = $title ?? 'Changer le mot de passe - Papyrus IUC';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-key"></i> Changer le Mot de Passe</h1>
        <a href="/papyrus/public/index.php?page=profile" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour au profil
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

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-lock"></i> Nouveau Mot de Passe</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/papyrus/public/index.php?page=change-password&action=process">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Mot de passe actuel *</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Nouveau mot de passe *</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <div class="form-text">
                                Le mot de passe doit contenir au moins 8 caractères, dont une majuscule, une minuscule, un chiffre et un caractère spécial.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmer le nouveau mot de passe *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Changer le Mot de Passe
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Conseils de Sécurité</h5>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Utilisez un mot de passe unique et complexe</li>
                        <li>Ne réutilisez pas ce mot de passe pour d'autres comptes</li>
                        <li>Changez régulièrement votre mot de passe</li>
                        <li>N'utilisez pas d'informations personnelles évidentes</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Vérification de la correspondance des mots de passe
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    const submitButton = document.querySelector('button[type="submit"]');
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity("Les mots de passe ne correspondent pas");
        submitButton.disabled = true;
    } else {
        this.setCustomValidity("");
        submitButton.disabled = false;
    }
});
</script>

<?php // Content is rendered by renderView(); do not include layout here ?>