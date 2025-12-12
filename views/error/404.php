<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Error 404 - Page non trouvée
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>

<div class="error-container" style="display: flex; align-items: center; justify-content: center; min-height: 60vh; padding: 2rem;">
    <div class="error-content" style="text-align: center; max-width: 600px;">
        <!-- Illustration d'erreur -->
        <div class="error-illustration" style="margin-bottom: 2rem;">
            <ion-icon name="document-outline" style="font-size: 6rem; color: var(--primary-blue); opacity: 0.6;"></ion-icon>
        </div>

        <!-- Code d'erreur -->
        <h1 style="font-size: 4rem; font-weight: var(--font-weight-bold); color: var(--primary-blue); margin-bottom: 1rem;">
            404
        </h1>

        <!-- Titre de l'erreur -->
        <h2 style="font-size: 2rem; font-weight: var(--font-weight-medium); color: var(--dark-gray); margin-bottom: 1rem;">
            Page non trouvée
        </h2>

        <!-- Description -->
        <p style="color: var(--text-gray); font-size: var(--font-size-lg); line-height: 1.6; margin-bottom: 2rem;">
            Désolé, la page que vous recherchez n'existe pas ou a été déplacée.
            <br>Vérifiez l'URL ou retournez à l'accueil.
        </p>

        <!-- Actions -->
        <div class="error-actions" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <button onclick="history.back()" class="btn btn-secondary">
                <ion-icon name="arrow-back"></ion-icon>
                <span>Retour</span>
            </button>

            <?php if ($is_logged_in): ?>
                <?php if ($is_admin): ?>
                    <a href="/papyrus/public/index.php?page=admin-dashboard" class="btn btn-primary">
                        <ion-icon name="home"></ion-icon>
                        <span>Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="/papyrus/public/index.php?page=catalog" class="btn btn-primary">
                        <ion-icon name="library"></ion-icon>
                        <span>Catalogue</span>
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/papyrus/public/index.php" class="btn btn-primary">
                    <ion-icon name="home"></ion-icon>
                    <span>Accueil</span>
                </a>
            <?php endif; ?>
        </div>

        <!-- Liens utiles -->
        <?php if ($is_logged_in): ?>
            <div class="error-links" style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-gray);">
                <p style="color: var(--text-gray); font-size: var(--font-size-sm); margin-bottom: 1rem;">
                    Liens rapides :
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <?php if ($is_admin): ?>
                        <a href="/papyrus/public/index.php?page=admin-users" style="color: var(--primary-blue); text-decoration: none; font-size: var(--font-size-sm);">
                            Utilisateurs
                        </a>
                        <span style="color: var(--border-gray);">•</span>
                        <a href="/papyrus/public/index.php?page=admin-books" style="color: var(--primary-blue); text-decoration: none; font-size: var(--font-size-sm);">
                            Livres
                        </a>
                        <span style="color: var(--border-gray);">•</span>
                        <a href="/papyrus/public/index.php?page=admin-loans" style="color: var(--primary-blue); text-decoration: none; font-size: var(--font-size-sm);">
                            Emprunts
                        </a>
                    <?php else: ?>
                        <a href="/papyrus/public/index.php?page=catalog" style="color: var(--primary-blue); text-decoration: none; font-size: var(--font-size-sm);">
                            Catalogue
                        </a>
                        <span style="color: var(--border-gray);">•</span>
                        <a href="/papyrus/public/index.php?page=profile" style="color: var(--primary-blue); text-decoration: none; font-size: var(--font-size-sm);">
                            Mon Profil
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Animation CSS -->
<style>
.error-container {
    animation: fadeIn 0.5s ease-in-out;
}

.error-illustration ion-icon {
    animation: float 3s ease-in-out infinite;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes float {
    0%, 100% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-10px);
    }
}
</style>
