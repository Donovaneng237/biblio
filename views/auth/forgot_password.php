<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Mot de passe oublié - Page de réinitialisation du mot de passe
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

// Cette vue est rendue sans le layout principal
$data['no_layout'] = true;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?= htmlspecialchars($title ?? 'Mot de passe oublié - Papyrus IUC') ?></title>
    <meta name="description" content="Réinitialisation du mot de passe - Système Papyrus IUC">
    <meta name="robots" content="noindex, nofollow">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/papyrus/public/assets/img/favicon.ico">

    <!-- CSS -->
    <link rel="stylesheet" href="/papyrus/public/assets/css/style.css">

    <!-- Ionicons -->
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
</head>
<body>
    <!-- Messages Flash -->
    <?php if (!empty($flash_messages)): ?>
        <div class="flash-messages" style="position: fixed; top: 20px; right: 20px; z-index: 2000; max-width: 400px;">
            <?php foreach ($flash_messages as $message): ?>
                <div class="flash-message <?= htmlspecialchars($message['type']) ?> fade-in">
                    <ion-icon name="<?= getFlashIcon($message['type']) ?>"></ion-icon>
                    <?= htmlspecialchars($message['message']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Container Principal Split Screen -->
    <div class="login-container">
        <!-- Partie Gauche - Illustration & Branding -->
        <div class="login-illustration">
            <div class="login-illustration-content">
                <!-- Logo/Icon -->
                <div class="login-logo mb-lg">
                    <ion-icon name="library" style="font-size: 4rem;"></ion-icon>
                </div>

                <!-- Titre Principal -->
                <h1>Papyrus</h1>
                <p class="mb-lg">Système de Gestion de Bibliothèque</p>

                <!-- Informations IUC -->
                <div class="institution-info">
                    <h3 style="font-size: 1.5rem; font-weight: 500; margin-bottom: 1rem;">
                        Institut Universitaire de la Côte
                    </h3>
                    <p style="opacity: 0.8; line-height: 1.8;">
                        Réinitialisez votre mot de passe pour accéder à votre espace personnel.
                    </p>
                </div>

                <!-- Decorative Elements -->
                <div class="decoration-dots" style="margin-top: 2rem;">
                    <div style="display: flex; justify-content: center; gap: 8px;">
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.4);"></div>
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.6);"></div>
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.8);"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Partie Droite - Formulaire de Réinitialisation -->
        <div class="login-form-container">
            <div class="login-form">
                <!-- Header du Formulaire -->
                <div class="login-header">
                    <h2>Mot de passe oublié</h2>
                    <p>Entrez votre adresse email pour recevoir un lien de réinitialisation</p>
                </div>

                <!-- Formulaire -->
                <form method="POST" action="/papyrus/public/index.php?page=forgot-password&action=send-reset-link" class="fade-in" id="forgotPasswordForm">
                    <!-- Token CSRF -->
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

                    <!-- Champ Email -->
                    <div class="form-group">
                        <label for="email" class="form-label required">Adresse Email</label>
                        <div style="position: relative;">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                placeholder="exemple@iuc.edu.ci"
                                style="padding-left: 3rem;"
                                required
                                autocomplete="email"
                                autofocus
                            >
                            <ion-icon name="mail" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-gray);"></ion-icon>
                        </div>
                        <div class="form-help">
                            Entrez l'adresse email associée à votre compte
                        </div>
                    </div>

                    <!-- Bouton d'envoi -->
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-lg w-100" id="submit-btn">
                            <ion-icon name="send"></ion-icon>
                            <span>Envoyer le lien</span>
                        </button>
                    </div>

                    <!-- Lien de retour -->
                    <div class="form-group text-center">
                        <a href="/papyrus/public/index.php?page=login" class="text-primary">
                            <ion-icon name="arrow-back"></ion-icon>
                            Retour à la connexion
                        </a>
                    </div>
                </form>

                <!-- Footer -->
                <div class="login-footer" style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-gray);">
                    <p style="font-size: 14px; color: var(--text-gray); margin-bottom: 0.5rem;">
                        Besoin d'aide ?
                    </p>
                    <p style="font-size: 14px; color: var(--text-gray);">
                        Contactez l'administration à
                        <a href="mailto:support@iuc.edu.ci" style="color: var(--primary-blue);">support@iuc.edu.ci</a>
                    </p>
                </div>

                <!-- Copyright -->
                <div style="text-align: center; margin-top: 2rem;">
                    <p style="font-size: 12px; color: var(--text-gray);">
                        &copy; <?= date('Y') ?> Institut Universitaire de la Côte. Tous droits réservés.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Configuration
        const CONFIG = {
            baseUrl: '/papyrus/public/'
        };

        // Form Submission avec Loading State
        document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submit-btn');
            const btnText = submitBtn.querySelector('span');
            const btnIcon = submitBtn.querySelector('ion-icon');

            // Loading state
            submitBtn.disabled = true;
            btnIcon.name = 'hourglass';
            btnText.textContent = 'Envoi en cours...';

            // Reset après délai si pas de redirection
            setTimeout(() => {
                submitBtn.disabled = false;
                btnIcon.name = 'send';
                btnText.textContent = 'Envoyer le lien';
            }, 5000);
        });

        // Auto-hide Flash Messages
        setTimeout(() => {
            const flashMessages = document.querySelector('.flash-messages');
            if (flashMessages) {
                flashMessages.style.transition = 'opacity 0.5s ease';
                flashMessages.style.opacity = '0';
                setTimeout(() => {
                    flashMessages.style.display = 'none';
                }, 500);
            }
        }, 5000);

        // Input Focus Effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'transform 0.2s ease';
            });

            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>

<?php
/**
 * Fonction helper pour les icônes des messages flash
 */
function getFlashIcon(string $type): string
{
    $icons = [
        'success' => 'checkmark-circle',
        'error' => 'alert-circle',
        'warning' => 'warning',
        'info' => 'information-circle'
    ];

    return $icons[$type] ?? 'information-circle';
}
?>