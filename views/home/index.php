<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Home Index - Page d'accueil avec redirection
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

// Si l'utilisateur est connecté, rediriger vers le dashboard approprié
if ($is_logged_in) {
    if ($is_admin) {
        header('Location: index.php?page=admin-dashboard');
    } else {
        header('Location: index.php?page=catalog');
    }
    exit;
}
?>

<!-- Page d'accueil publique -->
<div class="home-container" style="min-height: 100vh; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);">
    <div class="home-content" style="display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem;">
        <div class="home-card" style="background: var(--white); border-radius: var(--border-radius-lg); box-shadow: var(--shadow-xl); padding: 3rem; text-align: center; max-width: 500px;">
            <!-- Logo -->
            <div class="home-logo" style="margin-bottom: 2rem;">
                <ion-icon name="library" style="font-size: 4rem; color: var(--primary-blue);"></ion-icon>
            </div>

            <!-- Titre -->
            <h1 style="color: var(--primary-blue); font-size: 2.5rem; font-weight: var(--font-weight-bold); margin-bottom: 1rem;">
                Papyrus
            </h1>

            <!-- Sous-titre -->
            <p style="color: var(--text-gray); font-size: var(--font-size-lg); margin-bottom: 2rem;">
                Système de Gestion de Bibliothèque<br>
                <strong>Institut Universitaire de la Côte</strong>
            </p>

            <!-- Description -->
            <div style="margin-bottom: 2rem; text-align: left;">
                <p style="color: var(--dark-gray); line-height: 1.6; margin-bottom: 1rem;">
                    Bienvenue dans votre bibliothèque numérique. Papyrus vous permet de :
                </p>
                <ul style="color: var(--text-gray); line-height: 1.8; margin-left: 1rem;">
                    <li>Consulter le catalogue hybride (livres physiques et numériques)</li>
                    <li>Gérer vos emprunts en temps réel</li>
                    <li>Télécharger les rapports de stage et mémoires</li>
                    <li>Suivre vos échéances de retour</li>
                </ul>
            </div>

            <!-- Bouton de connexion -->
            <div style="margin-bottom: 2rem;">
                <a href="index.php?page=login" class="btn btn-primary btn-lg">
                    <ion-icon name="log-in"></ion-icon>
                    <span>Se connecter</span>
                </a>
            </div>

            <!-- Informations de contact -->
            <div style="border-top: 1px solid var(--border-gray); padding-top: 1.5rem;">
                <p style="color: var(--text-gray); font-size: var(--font-size-sm); margin-bottom: 0.5rem;">
                    Besoin d'aide ?
                </p>
                <p style="color: var(--text-gray); font-size: var(--font-size-sm);">
                    Contactez-nous :
                    <a href="mailto:bibliotheque@iuc.edu.ci" style="color: var(--primary-blue); text-decoration: none;">
                        bibliotheque@iuc.edu.ci
                    </a>
                </p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div style="position: absolute; bottom: 1rem; width: 100%; text-align: center;">
        <p style="color: rgba(255,255,255,0.8); font-size: var(--font-size-sm);">
            &copy; <?= date('Y') ?> Institut Universitaire de la Côte. Tous droits réservés.
        </p>
    </div>
</div>

<!-- Scripts pour animations -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animation d'apparition
    const homeCard = document.querySelector('.home-card');
    if (homeCard) {
        homeCard.style.opacity = '0';
        homeCard.style.transform = 'translateY(20px)';
        homeCard.style.transition = 'all 0.6s ease';

        setTimeout(() => {
            homeCard.style.opacity = '1';
            homeCard.style.transform = 'translateY(0)';
        }, 100);
    }

    // Animation du logo
    const logo = document.querySelector('.home-logo ion-icon');
    if (logo) {
        logo.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1) rotate(10deg)';
            this.style.transition = 'transform 0.3s ease';
        });

        logo.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1) rotate(0deg)';
        });
    }
});
</script>
