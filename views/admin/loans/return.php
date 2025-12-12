<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Gestion des Emprunts - Validation d'un retour
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Valider un Retour</h1>
        <a href="/papyrus/public/index.php?page=admin-loans" class="btn btn-secondary">
            <ion-icon name="arrow-back"></ion-icon>
            Retour aux emprunts
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="/papyrus/public/index.php?page=admin-loans&action=return">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                        
                        <div class="mb-4">
                            <h5><ion-icon name="scan"></ion-icon> Retour d'exemplaire</h5>
                            <p class="text-muted">Scannez le code-barre de l'exemplaire à retourner</p>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="code_barre_exemplaire" class="form-label required">Code-barre de l'exemplaire</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <ion-icon name="barcode"></ion-icon>
                                    </span>
                                    <input type="text" name="code_barre_exemplaire" id="code_barre_exemplaire" class="form-control" 
                                           placeholder="Scannez ou entrez le code-barre" required autofocus>
                                </div>
                                <div class="form-text">Le code-barre de l'exemplaire physique à retourner</div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-success">
                                <ion-icon name="return-down-back"></ion-icon>
                                Valider le retour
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
                        <li>Scannez le code-barre de l'exemplaire à retourner</li>
                        <li>Le système mettra automatiquement à jour le statut de l'emprunt</li>
                        <li>Les retards seront automatiquement détectés et signalés</li>
                        <li>L'exemplaire sera marqué comme disponible pour d'autres emprunts</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Focus automatique sur le champ code-barre au chargement
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('code_barre_exemplaire').focus();
    });
</script>