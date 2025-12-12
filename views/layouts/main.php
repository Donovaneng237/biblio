<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Layout Principal - Template de base pour toutes les pages
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

// Variables disponibles :
// $content - Contenu de la page
// $title - Titre de la page
// $current_user - Utilisateur connecté
// $is_logged_in - Statut de connexion
// $is_admin - Statut administrateur
// $flash_messages - Messages flash
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title><?= htmlspecialchars($title ?? 'Papyrus - IUC') ?></title>
    <meta name="description" content="Système de gestion de bibliothèque - Institut Universitaire de la Côte">
    <meta name="robots" content="noindex, nofollow">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/papyrus/public/assets/img/favicon.ico">

    <!-- CSS -->
    <link rel="stylesheet" href="/papyrus/public/assets/css/style.css">

    <!-- Ionicons -->
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>

    <!-- Meta Security -->
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' https://unpkg.com; style-src 'self' 'unsafe-inline'; img-src 'self' data:;">
</head>
<body>
    <?php if ($is_logged_in): ?>
        <!-- Application avec Sidebar -->
        <div class="app-container">
            <!-- Sidebar Navigation -->
            <nav class="sidebar" id="sidebar">
                <div class="sidebar-header">
                    <a href="/papyrus/public/index.php" class="sidebar-logo">
                        <ion-icon name="library"></ion-icon>
                        <span>Papyrus</span>
                    </a>
                </div>

                <div class="sidebar-nav">
                    <?php if ($is_admin): ?>
                        <!-- Navigation Admin -->
                        <div class="nav-section">
                            <div class="nav-section-title">Administration</div>
                            <a href="/papyrus/public/index.php?page=admin-dashboard"
                               class="nav-item <?= (($_GET['page'] ?? '') === 'admin-dashboard') ? 'active' : '' ?>">
                                <ion-icon name="speedometer"></ion-icon>
                                <span>Dashboard</span>
                            </a>

                            <a href="/papyrus/public/index.php?page=admin-users"
                               class="nav-item <?= (($_GET['page'] ?? '') === 'admin-users') ? 'active' : '' ?>">
                                <ion-icon name="people"></ion-icon>
                                <span>Utilisateurs</span>
                            </a>

                            <a href="/papyrus/public/index.php?page=admin-books"
                               class="nav-item <?= (($_GET['page'] ?? '') === 'admin-books') ? 'active' : '' ?>">
                                <ion-icon name="library"></ion-icon>
                                <span>Gestion Livres</span>
                            </a>

                            <a href="/papyrus/public/index.php?page=admin-loans"
                               class="nav-item <?= (($_GET['page'] ?? '') === 'admin-loans') ? 'active' : '' ?>">
                                <ion-icon name="swap-horizontal"></ion-icon>
                                <span>Emprunts</span>
                            </a>

                            <a href="/papyrus/public/index.php?page=admin-stats"
                               class="nav-item <?= (($_GET['page'] ?? '') === 'admin-stats') ? 'active' : '' ?>">
                                <ion-icon name="analytics"></ion-icon>
                                <span>Statistiques</span>
                            </a>
                        </div>

                        <!-- Actions Rapides Admin -->
                        <div class="nav-section">
                            <div class="nav-section-title">Actions Rapides</div>
                            <a href="/papyrus/public/index.php?page=admin-loans&action=validate" class="nav-item">
                                <ion-icon name="checkmark-circle"></ion-icon>
                                <span>Valider Emprunt</span>
                            </a>

                            <a href="/papyrus/public/index.php?page=admin-loans&action=return" class="nav-item">
                                <ion-icon name="return-down-back"></ion-icon>
                                <span>Valider Retour</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Navigation Étudiant/Enseignant -->
                        <div class="nav-section">
                            <div class="nav-section-title">Bibliothèque</div>
                            <a href="/papyrus/public/index.php?page=catalog"
                               class="nav-item <?= (($_GET['page'] ?? '') === 'catalog') ? 'active' : '' ?>">
                                <ion-icon name="search"></ion-icon>
                                <span>Catalogue</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Navigation Commune -->
                    <div class="nav-section">
                        <div class="nav-section-title">Mon Compte</div>
                        <a href="/papyrus/public/index.php?page=profile"
                           class="nav-item <?= (($_GET['page'] ?? '') === 'profile') ? 'active' : '' ?>">
                            <ion-icon name="person"></ion-icon>
                            <span>Mon Profil</span>
                        </a>

                        <a href="/papyrus/public/index.php?page=change-password" class="nav-item">
                            <ion-icon name="lock-closed"></ion-icon>
                            <span>Mot de Passe</span>
                        </a>

                        <a href="/papyrus/public/index.php?page=logout" class="nav-item">
                            <ion-icon name="log-out"></ion-icon>
                            <span>Déconnexion</span>
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Contenu Principal -->
            <main class="main-content" id="main-content">
                <!-- Header -->
                <header class="header">
                    <div class="header-left">
                        <button class="btn btn-ghost btn-sm" id="sidebar-toggle">
                            <ion-icon name="menu"></ion-icon>
                        </button>

                        <h1 class="header-title"><?= htmlspecialchars($title ?? 'Papyrus') ?></h1>

                        <?php if (isset($breadcrumb) && !empty($breadcrumb)): ?>
                            <nav class="breadcrumb" aria-label="Navigation">
                                <?php foreach ($breadcrumb as $index => $item): ?>
                                    <?php if ($index > 0): ?>
                                        <span class="breadcrumb-separator">/</span>
                                    <?php endif; ?>

                                    <?php if (isset($item['url'])): ?>
                                        <a href="<?= htmlspecialchars($item['url']) ?>"><?= htmlspecialchars($item['label']) ?></a>
                                    <?php else: ?>
                                        <span><?= htmlspecialchars($item['label']) ?></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>
                    </div>

                    <div class="header-right">
                        <!-- Notifications (future feature) -->
                        <button class="btn btn-ghost btn-sm" title="Notifications" disabled>
                            <ion-icon name="notifications"></ion-icon>
                        </button>

                        <!-- Menu Utilisateur -->
                        <div class="user-menu" id="user-menu">
                            <div class="user-avatar">
                                <?= strtoupper(substr($current_user['prenom'] ?? 'U', 0, 1)) ?>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars($current_user['prenom'] ?? '') ?> <?= htmlspecialchars($current_user['nom'] ?? '') ?></div>
                                <div class="user-role text-sm text-secondary">
                                    <?php
                                    $roleLabels = [
                                        'admin' => 'Administrateur',
                                        'enseignant' => 'Enseignant',
                                        'etudiant' => 'Étudiant'
                                    ];
                                    echo $roleLabels[$current_user['role']] ?? ucfirst($current_user['role']);
                                    ?>
                                </div>
                            </div>
                            <ion-icon name="chevron-down"></ion-icon>
                        </div>
                    </div>
                </header>

                <!-- Messages Flash -->
                <?php if (!empty($flash_messages)): ?>
                    <div class="flash-messages">
                        <?php foreach ($flash_messages as $message): ?>
                            <div class="flash-message <?= htmlspecialchars($message['type']) ?> fade-in">
                                <ion-icon name="<?php
                                    $icons = [
                                        'success' => 'checkmark-circle',
                                        'error' => 'alert-circle',
                                        'warning' => 'warning',
                                        'info' => 'information-circle'
                                    ];
                                    echo $icons[$message['type']] ?? 'information-circle';
                                ?>"></ion-icon>
                                <?= htmlspecialchars($message['message']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Contenu de la Page -->
                <div class="page-content">
                    <?= $content ?>
                </div>
            </main>
        </div>

    <?php else: ?>
        <!-- Pages publiques (login, etc.) -->
        <div class="public-container">
            <!-- Messages Flash pour pages publiques -->
            <?php if (!empty($flash_messages)): ?>
                <div class="flash-messages">
                    <?php foreach ($flash_messages as $message): ?>
                        <div class="flash-message <?= htmlspecialchars($message['type']) ?> fade-in">
                            <ion-icon name="<?php
                                $icons = [
                                    'success' => 'checkmark-circle',
                                    'error' => 'alert-circle',
                                    'warning' => 'warning',
                                    'info' => 'information-circle'
                                ];
                                echo $icons[$message['type']] ?? 'information-circle';
                            ?>"></ion-icon>
                            <?= htmlspecialchars($message['message']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    <?php endif; ?>

    <!-- Scripts JavaScript -->
    <script>
        // Configuration globale
        window.PAPYRUS_CONFIG = {
            baseUrl: '/papyrus/public/',
            isLoggedIn: <?= json_encode($is_logged_in) ?>,
            isAdmin: <?= json_encode($is_admin) ?>,
            currentUser: <?= json_encode($current_user ?? null) ?>
        };
    </script>

    <script src="/papyrus/public/assets/js/main.js"></script>

    <!-- Scripts spécifiques aux pages -->
    <?php if (isset($page_scripts) && !empty($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?= htmlspecialchars($script) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Scripts inline -->
    <?php if (isset($inline_scripts) && !empty($inline_scripts)): ?>
        <script>
            <?= $inline_scripts ?>
        </script>
    <?php endif; ?>
</body>
</html>

<?php
// All flash icon handling is now done directly in this file to avoid redeclaration errors
?>