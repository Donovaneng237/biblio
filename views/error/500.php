<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Error 500 - Erreur serveur interne
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>

<div class="server-error-container" style="display: flex; align-items: center; justify-content: center; min-height: 60vh; padding: 2rem;">
    <div class="server-error-content" style="text-align: center; max-width: 600px;">
        <!-- Illustration d'erreur -->
        <div class="server-error-illustration" style="margin-bottom: 2rem;">
            <ion-icon name="warning" style="font-size: 6rem; color: var(--warning); opacity: 0.8;"></ion-icon>
        </div>

        <!-- Code d'erreur -->
        <h1 style="font-size: 4rem; font-weight: var(--font-weight-bold); color: var(--warning); margin-bottom: 1rem;">
            500
        </h1>

        <!-- Titre de l'erreur -->
        <h2 style="font-size: 2rem; font-weight: var(--font-weight-medium); color: var(--dark-gray); margin-bottom: 1rem;">
            Erreur serveur interne
        </h2>

        <!-- Description -->
        <p style="color: var(--text-gray); font-size: var(--font-size-lg); line-height: 1.6; margin-bottom: 2rem;">
            Une erreur technique s'est produite sur le serveur.
            <br>Nos équipes ont été automatiquement notifiées et travaillent à la résolution du problème.
        </p>

        <!-- Message personnalisé d'erreur -->
        <?php if (isset($error_message) && !empty($error_message)): ?>
            <div class="error-details" style="background: var(--light-gray); padding: 1.5rem; border-radius: var(--border-radius); margin-bottom: 2rem; border-left: 4px solid var(--warning);">
                <p style="color: var(--dark-gray); font-size: var(--font-size-base); margin: 0;">
                    <ion-icon name="information-circle" style="vertical-align: middle; margin-right: 0.5rem; color: var(--warning);"></ion-icon>
                    <?= htmlspecialchars($error_message) ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- Suggestions pour l'utilisateur -->
        <div class="error-suggestions" style="background: var(--light-blue); padding: 1.5rem; border-radius: var(--border-radius); margin-bottom: 2rem; text-align: left;">
            <h4 style="color: var(--primary-blue); margin-bottom: 1rem; text-align: center;">
                <ion-icon name="bulb" style="vertical-align: middle; margin-right: 0.5rem;"></ion-icon>
                Que faire ?
            </h4>
            <ul style="color: var(--dark-gray); line-height: 1.6; margin: 0; padding-left: 1.5rem;">
                <li>Actualisez la page dans quelques instants</li>
                <li>Vérifiez votre connexion internet</li>
                <li>Essayez de naviguer vers une autre page</li>
                <li>Si le problème persiste, contactez le support technique</li>
            </ul>
        </div>

        <!-- Actions -->
        <div class="server-error-actions" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-bottom: 2rem;">
            <button onclick="location.reload()" class="btn btn-warning">
                <ion-icon name="refresh"></ion-icon>
                <span>Actualiser</span>
            </button>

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

        <!-- Support technique -->
        <div class="support-section" style="border-top: 1px solid var(--border-gray); padding-top: 2rem;">
            <h4 style="color: var(--dark-gray); margin-bottom: 1rem;">
                <ion-icon name="headset" style="vertical-align: middle; margin-right: 0.5rem; color: var(--primary-blue);"></ion-icon>
                Support technique
            </h4>

            <div style="display: flex; gap: 2rem; justify-content: center; flex-wrap: wrap; margin-bottom: 1rem;">
                <div style="text-align: center;">
                    <ion-icon name="mail" style="font-size: 1.5rem; color: var(--primary-blue); margin-bottom: 0.5rem;"></ion-icon>
                    <p style="color: var(--text-gray); font-size: var(--font-size-sm); margin: 0;">
                        <a href="mailto:support@iuc.edu.ci" style="color: var(--primary-blue); text-decoration: none;">
                            support@iuc.edu.ci
                        </a>
                    </p>
                </div>

                <div style="text-align: center;">
                    <ion-icon name="call" style="font-size: 1.5rem; color: var(--primary-blue); margin-bottom: 0.5rem;"></ion-icon>
                    <p style="color: var(--text-gray); font-size: var(--font-size-sm); margin: 0;">
                        +225 XX XX XX XX
                    </p>
                </div>

                <div style="text-align: center;">
                    <ion-icon name="time" style="font-size: 1.5rem; color: var(--primary-blue); margin-bottom: 0.5rem;"></ion-icon>
                    <p style="color: var(--text-gray); font-size: var(--font-size-sm); margin: 0;">
                        Lun-Ven 8h-18h
                    </p>
                </div>
            </div>
        </div>

        <!-- Informations techniques (si développement) -->
        <?php if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE && isset($debug_info)): ?>
            <div class="debug-info" style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: var(--border-radius); text-align: left; font-family: monospace; font-size: 12px;">
                <details>
                    <summary style="cursor: pointer; color: var(--primary-blue); margin-bottom: 0.5rem;">
                        Informations de débogage (développement)
                    </summary>
                    <pre style="background: #ffffff; padding: 1rem; border-radius: var(--border-radius); overflow-x: auto; white-space: pre-wrap;">
<?= isset($debug_info) ? htmlspecialchars($debug_info) : 'Aucune information de débogage disponible' ?>
                    </pre>
                </details>
            </div>
        <?php endif; ?>

        <!-- Footer d'erreur -->
        <div class="error-footer" style="margin-top: 2rem; font-size: var(--font-size-sm); color: var(--medium-gray);">
            <p>
                Référence d'erreur: #<?= uniqid() ?> |
                <?= date('d/m/Y H:i:s') ?> |
                IP: <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'Inconnue') ?>
            </p>
        </div>
    </div>
</div>

<!-- Animation CSS -->
<style>
.server-error-container {
    animation: fadeIn 0.6s ease-in-out;
}

.server-error-illustration ion-icon {
    animation: pulse 2s ease-in-out infinite;
}

.error-suggestions {
    position: relative;
    overflow: hidden;
}

.error-suggestions::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--info), transparent);
    animation: slide 3s infinite;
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

@keyframes pulse {
    0%, 100% {
        opacity: 0.8;
        transform: scale(1);
    }
    50% {
        opacity: 1;
        transform: scale(1.05);
    }
}

@keyframes slide {
    0% {
        left: -100%;
    }
    100% {
        left: 100%;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .server-error-actions {
        flex-direction: column;
        align-items: center;
    }

    .server-error-actions .btn {
        width: 100%;
        max-width: 200px;
    }
}
</style>

<!-- JavaScript pour auto-refresh et diagnostics -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    let refreshCount = 0;
    const maxAutoRefresh = 3;

    // Auto-refresh intelligent (3 tentatives max)
    if (sessionStorage.getItem('error_500_count')) {
        refreshCount = parseInt(sessionStorage.getItem('error_500_count'));
    }

    if (refreshCount < maxAutoRefresh) {
        // Tentative de refresh automatique après 5 secondes
        setTimeout(() => {
            sessionStorage.setItem('error_500_count', refreshCount + 1);
            console.log(`Tentative de récupération automatique ${refreshCount + 1}/${maxAutoRefresh}`);
            location.reload();
        }, 5000);

        // Afficher un compteur
        const refreshBtn = document.querySelector('button[onclick="location.reload()"]');
        if (refreshBtn) {
            let countdown = 5;
            const originalText = refreshBtn.innerHTML;

            const timer = setInterval(() => {
                refreshBtn.innerHTML = `<ion-icon name="refresh"></ion-icon> Auto-refresh dans ${countdown}s`;
                countdown--;

                if (countdown < 0) {
                    clearInterval(timer);
                    refreshBtn.innerHTML = originalText;
                }
            }, 1000);
        }
    } else {
        // Trop de tentatives, arrêter l'auto-refresh
        sessionStorage.removeItem('error_500_count');
        console.warn('Trop de tentatives de récupération automatique. Auto-refresh désactivé.');

        // Afficher un message
        const container = document.querySelector('.server-error-content');
        const notice = document.createElement('div');
        notice.style.cssText = 'background: var(--warning); color: white; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;';
        notice.innerHTML = `
            <ion-icon name="alert-circle" style="vertical-align: middle; margin-right: 0.5rem;"></ion-icon>
            Problème persistant détecté. Veuillez contacter le support technique.
        `;
        container.insertBefore(notice, container.firstChild);
    }

    // Diagnostic de connectivité
    if (navigator.onLine === false) {
        const offlineNotice = document.createElement('div');
        offlineNotice.style.cssText = 'background: var(--error); color: white; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 1rem;';
        offlineNotice.innerHTML = `
            <ion-icon name="wifi-off" style="vertical-align: middle; margin-right: 0.5rem;"></ion-icon>
            Connexion internet interrompue. Vérifiez votre connexion.
        `;
        document.querySelector('.server-error-content').insertBefore(
            offlineNotice,
            document.querySelector('.server-error-content').firstChild
        );
    }
});

// Nettoyer le compteur d'erreurs lors du succès d'une navigation
window.addEventListener('beforeunload', function() {
    sessionStorage.removeItem('error_500_count');
});
</script>
