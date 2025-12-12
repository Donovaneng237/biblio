<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Gestion des Utilisateurs - Modification d'un utilisateur
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Modifier un Utilisateur</h1>
        <a href="/papyrus/public/index.php?page=admin-users" class="btn btn-secondary">
            <ion-icon name="arrow-back"></ion-icon>
            Retour à la liste
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="/papyrus/public/index.php?page=admin-users&action=edit&id=<?= $user['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="uuid" class="form-label required">Matricule/UUID</label>
                                <input type="text" name="uuid" id="uuid" class="form-control" 
                                       value="<?= htmlspecialchars($user['uuid'] ?? '') ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="role" class="form-label required">Rôle</label>
                                <select name="role" id="role" class="form-select" required>
                                    <option value="">Sélectionnez un rôle</option>
                                    <option value="admin" <?= isset($user['role']) && $user['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                                    <option value="enseignant" <?= isset($user['role']) && $user['role'] === 'enseignant' ? 'selected' : '' ?>>Enseignant</option>
                                    <option value="etudiant" <?= isset($user['role']) && $user['role'] === 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="nom" class="form-label required">Nom</label>
                                <input type="text" name="nom" id="nom" class="form-control" 
                                       value="<?= htmlspecialchars($user['nom'] ?? '') ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="prenom" class="form-label required">Prénom</label>
                                <input type="text" name="prenom" id="prenom" class="form-control" 
                                       value="<?= htmlspecialchars($user['prenom'] ?? '') ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="email" class="form-label required">Email</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="filiere_departement" class="form-label">Filière/Département</label>
                                <input type="text" name="filiere_departement" id="filiere_departement" class="form-control" 
                                       value="<?= htmlspecialchars($user['filiere_departement'] ?? '') ?>">
                            </div>
                            
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <ion-icon name="information-circle"></ion-icon>
                                    <strong>Information :</strong> Laissez les champs de mot de passe vides pour conserver le mot de passe actuel.
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="password" class="form-label">Nouveau mot de passe</label>
                                <input type="password" name="password" id="password" class="form-control" minlength="8">
                                <div class="form-text">Minimum 8 caractères (laisser vide pour ne pas modifier)</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="password_confirm" class="form-label">Confirmer le nouveau mot de passe</label>
                                <input type="password" name="password_confirm" id="password_confirm" class="form-control">
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <ion-icon name="save"></ion-icon>
                                Mettre à jour
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <ion-icon name="refresh"></ion-icon>
                                Réinitialiser
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>