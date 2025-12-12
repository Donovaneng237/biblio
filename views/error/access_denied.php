<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Error Access Denied - Accès refusé
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>

<div class="access-denied-container" style="display: flex; align-items: center; justify-content: center; min-height: 60vh; padding: 2rem;">
    <div class="access-denied-content" style="text-align: center; max-width: 600px;">
        <!-- Illustration d'erreur -->
        <div class="access-denied-illustration" style="margin-bottom: 2rem;">
            <ion-icon name="lock-closed" style="font-size: 6rem; color: var(--error); opacity: 0.8;"></ion-icon>
        </div>

        <!-- Code d'erreur -->
        <h1 style="font-size: 4rem; font-weight: var(--font-weight-bold); color: var(--error); margin-bottom: 1rem;">
            403
        </h1>

        <!-- Titre de l'erreur -->
        <h2 style="font-size: 2rem; font-weight: var(--font-weight-medium); color: var(--dark-gray); margin-bottom: 1rem;">
            Accès refusé
        </h2>

        <!-- Description -->
        <p style="color: var(--text-gray); font-size: var(--font-size-lg); line-height: 1.6; margin-bottom: 2rem;">
            Vous n'avez pas les autorisations nécessaires pour accéder à cette page.
            <br>Cette section est réservée <?= $is_admin ? 'aux super-administrateurs' : 'aux administrateurs' ?>.
        </p>

        <!-- Informations sur l'utilisateur connecté -->
        <?php if ($is_logged_in && $user): ?>
            <div class="user-info" style="background: var(--light-gray); padding: 1.5rem; border-radius: var(--border-radius); margin-bottom: 2rem;">
                <p style="color: var(--dark-gray); margin-bottom: 0.5rem;">
                    <strong>Connecté en tant que :</strong>
                </p>
                <p style="color: var(--text-gray); font-size: var(--font-size-sm);">
                    <?= htmlspecialchars($user['prenom'] ?? '') ?> <?= htmlspecialchars($user['nom'] ?? '') ?>
                    <br>
                    <span class="badge <?= $user['role'] === 'admin' ? 'info' : 'neutral' ?>">
                        <?php
                        $roleLabels = [
                            'admin' => '🛡️ Administrateur',
                            'enseignant' => '👨‍🏫 Enseignant',
                            'etudiant' => '🎓 Étudiant'
                        ];
                        echo $roleLabels[$user['role']] ?? ucfirst($user['role']);
                        ?>
                    </span>
                </p>
            </div>
        <?php endif; ?>

        <!-- Actions -->
        <div class="access-denied-actions" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <button onclick="history.back()" class="btn btn-secondary">
                <ion-icon name="arrow-back"></ion-icon>
                <span>Retour</span>
            </button>

            <?php if ($is_logged_in): ?>
                <?php if ($is_admin): ?>
                    <a href="/papyrus/public/index.php?page=admin-dashboard" class="btn btn-primary">
                        <ion-icon name="speedometer"></ion-icon>
                        <span>Mon Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="/papyrus/public/index.php?page=catalog" class="btn btn-primary">
                        <ion-icon name="library"></ion-icon>
                        <span>Catalogue</span>
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/papyrus/public/index.php?page=login" class="btn btn-primary">
                    <ion-icon name="log-in"></ion-icon>
                    <span>Se connecter</span>
                </a>
            <?php endif; ?>
        </div>

        <!-- Contact support -->
        <div class="support-info" style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-gray);">
            <p style="color: var(--text-gray); font-size: var(--font-size-sm); margin-bottom: 1rem;">
                Si vous pensez qu'il s'agit d'une erreur, contactez l'administration :
            </p>
            <p style="color: var(--text-gray); font-size: var(--font-size-sm);">
                <ion-icon name="mail" style="vertical-align: middle; margin-right: 0.5rem;"></ion-icon>
                <a href="mailto:admin@iuc.edu.ci" style="color: var(--primary-blue); text-decoration: none;">
                    admin@iuc.edu.ci
                </a>
            </p>
        </div>

        <!-- Informations de sécurité -->
        <div class="security-info" style="margin-top: 2rem; font-size: var(--font-size-sm); color: var(--text-gray);">
            <p style="margin-bottom: 0.5rem;">
                <ion-icon name="information-circle" style="vertical-align: middle; margin-right: 0.5rem;"></ion-icon>
                Cette tentative d'accès a été enregistrée à des fins de sécurité.
            </p>
            <p style="font-size: 12px; color: var(--medium-gray);">
                IP: <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'Inconnue') ?> |
                Date: <?= date('d/m/Y H:i:s') ?>
            </p>
        </div>
    </div>
</div>

<!-- Animation CSS -->
<style>
.access-denied-container {
    animation: slideUp 0.5s ease-out;
}

.access-denied-illustration ion-icon {
    animation: shake 2s ease-in-out infinite;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes shake {
    0%, 100% {
        transform: translateX(0);
    }
    10%, 30%, 50%, 70%, 90% {
        transform: translateX(-2px);
    }
    20%, 40%, 60%, 80% {
        transform: translateX(2px);
    }
}

.user-info {
    position: relative;
    overflow: hidden;
}

.user-info::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--primary-blue), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% {
        left: -100%;
    }
    100% {
        left: 100%;
    }
}
</style>

<!-- Script de sécurité -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Log de tentative d'accès (côté client)
    console.warn('🔒 Tentative d\'accès non autorisée détectée');

    // Empêcher l'inspection sur cette page (mesure basique)
    document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I')) {
            e.preventDefault();
        }
    });
});
</script>
