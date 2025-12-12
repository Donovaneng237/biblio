<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Login - Page de connexion split-screen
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

    <title><?= htmlspecialchars($title ?? 'Connexion - Papyrus IUC') ?></title>
    <meta name="description" content="Connexion au système Papyrus - Institut Universitaire de la Côte">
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
                        Accédez à votre espace personnel pour consulter le catalogue,
                        gérer vos emprunts et découvrir nos ressources numériques.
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

        <!-- Partie Droite - Formulaire de Connexion -->
        <div class="login-form-container">
            <div class="login-form">
                <!-- Header du Formulaire -->
                <div class="login-header">
                    <h2>Connexion</h2>
                    <p>Connectez-vous avec votre email ou matricule</p>
                </div>

                <!-- Formulaire -->
                <form method="POST" action="/papyrus/public/index.php?page=login&action=process" class="fade-in" id="loginForm">
                    <!-- Token CSRF -->
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

                    <!-- Champ Login (Email ou Matricule) -->
                    <div class="form-group">
                        <label for="login" class="form-label required">Email ou Matricule</label>
                        <div style="position: relative;">
                            <input
                                type="text"
                                id="login"
                                name="login"
                                class="form-control"
                                placeholder="exemple@iuc.edu.ci ou ETU2024001"
                                style="padding-left: 3rem;"
                                required
                                autocomplete="username"
                                autofocus
                            >
                            <ion-icon name="person" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-gray);"></ion-icon>
                        </div>
                        <div class="form-help">
                            Utilisez votre adresse email institutionnelle ou votre matricule étudiant
                        </div>
                    </div>

                    <!-- Champ Mot de Passe -->
                    <div class="form-group">
                        <label for="password" class="form-label required">Mot de passe</label>
                        <div style="position: relative;">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Votre mot de passe"
                                style="padding-left: 3rem; padding-right: 3rem;"
                                required
                                autocomplete="current-password"
                            >
                            <ion-icon name="lock-closed" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-gray);"></ion-icon>
                            <button
                                type="button"
                                id="toggle-password"
                                style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-gray); cursor: pointer;"
                                title="Afficher/masquer le mot de passe"
                            >
                                <ion-icon name="eye-off" id="password-icon"></ion-icon>
                            </button>
                        </div>
                    </div>

                    <!-- Options -->
                    <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-check">
                            <input type="checkbox" name="remember_me" value="1" style="margin-right: 0.5rem;">
                            <span style="font-size: 14px;">Se souvenir de moi</span>
                        </label>
                    </div>

                    <!-- Bouton de Connexion -->
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-lg w-100" id="login-btn">
                            <ion-icon name="log-in"></ion-icon>
                            <span>Se connecter</span>
                        </button>
                    </div>

                    <!-- Informations de Test -->
                    <?php if (defined('DEVELOPMENT_MODE') && constant('DEVELOPMENT_MODE')): ?>
                        <div class="form-group">
                            <div style="background: var(--light-blue); padding: 1rem; border-radius: var(--border-radius); font-size: 14px;">
                                <strong>Comptes de test :</strong><br>
                                <small style="color: var(--text-gray);">
                                    Admin: admin@iuc.edu.ci<br>
                                    Étudiant: k.assou@etudiant.iuc.edu.ci<br>
                                    Mot de passe: password123
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Lien Mot de passe oublié -->
                    <div class="form-group text-center">
                        <a href="/papyrus/public/index.php?page=forgot-password" class="text-primary" style="font-size: 14px;">
                            <ion-icon name="help-circle"></ion-icon>
                            Mot de passe oublié ?
                        </a>
                    </div>
                </form>

                <!-- Footer -->
                <div class="login-footer" style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-gray);">
                    <p style="font-size: 14px; color: var(--text-gray); margin-bottom: 0.5rem;">
                        Problème de connexion ?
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
            baseUrl: '/papyrus/public/',
            maxAttempts: 5
        };

        // Toggle Password Visibility
        document.getElementById('toggle-password').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('password-icon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.name = 'eye';
            } else {
                passwordInput.type = 'password';
                passwordIcon.name = 'eye-off';
            }
        });

        // Form Submission avec Loading State
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('login-btn');
            const btnText = submitBtn.querySelector('span');
            const btnIcon = submitBtn.querySelector('ion-icon');

            // Loading state
            submitBtn.disabled = true;
            btnIcon.name = 'hourglass';
            btnText.textContent = 'Connexion...';

            // Reset après délai si pas de redirection
            setTimeout(() => {
                submitBtn.disabled = false;
                btnIcon.name = 'log-in';
                btnText.textContent = 'Se connecter';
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

        // Keyboard Navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                e.preventDefault();
                const form = document.getElementById('loginForm');
                const firstEmptyField = form.querySelector('input[required]:invalid');

                if (firstEmptyField) {
                    firstEmptyField.focus();
                } else {
                    form.submit();
                }
            }
        });

        // Responsive Adjustments
        function adjustLayout() {
            const container = document.querySelector('.login-container');
            if (window.innerWidth <= 768) {
                container.style.gridTemplateColumns = '1fr';
            } else {
                container.style.gridTemplateColumns = '1fr 1fr';
            }
        }

        window.addEventListener('resize', adjustLayout);
        window.addEventListener('load', adjustLayout);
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
