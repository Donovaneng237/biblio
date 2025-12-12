<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Gestion des Emprunts - Validation d'un nouvel emprunt
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Valider un Emprunt</h1>
        <a href="/papyrus/public/index.php?page=admin-loans" class="btn btn-secondary">
            <ion-icon name="arrow-back"></ion-icon>
            Retour aux emprunts
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="/papyrus/public/index.php?page=admin-loans&action=validate">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                        
                        <div class="mb-4">
                            <h5><ion-icon name="scan"></ion-icon> Informations de l'emprunt</h5>
                            <p class="text-muted">Scannez ou entrez manuellement les codes-barres</p>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="matricule" class="form-label required">Matricule de l'utilisateur</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <ion-icon name="person"></ion-icon>
                                    </span>
                                    <input type="text" name="matricule" id="matricule" class="form-control" 
                                           placeholder="Ex: ETU2024001" required autofocus>
                                </div>
                                <div class="form-text">Le matricule ou UUID de l'utilisateur</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="code_barre_exemplaire" class="form-label required">Code-barre de l'exemplaire</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <ion-icon name="barcode"></ion-icon>
                                    </span>
                                    <input type="text" name="code_barre_exemplaire" id="code_barre_exemplaire" class="form-control" 
                                           placeholder="Ex: LIV2024001" required>
                                </div>
                                <div class="form-text">Le code-barre de l'exemplaire physique</div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <ion-icon name="checkmark-circle"></ion-icon>
                                Valider l'emprunt
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <ion-icon name="refresh"></ion-icon>
                                Réinitialiser
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-body">
                    <h5><ion-icon name="information-circle"></ion-icon> Instructions</h5>
                    <ul>
                        <li>Entrez le matricule de l'utilisateur (format: ETU2024001, ENSEI2024001, etc.)</li>
                        <li>Scannez ou entrez le code-barre de l'exemplaire physique</li>
                        <li>Le système vérifiera automatiquement la disponibilité de l'exemplaire</li>
                        <li>La durée standard d'emprunt est de 14 jours</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Focus automatique sur le champ matricule au chargement
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('matricule').focus();
    });
    
    // Soumission avec Enter
    document.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            // Si le champ matricule est rempli et pas le code-barre, focus sur code-barre
            if (document.getElementById('matricule').value && !document.getElementById('code_barre_exemplaire').value) {
                document.getElementById('code_barre_exemplaire').focus();
            }
        }
    });
</script>