<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/fonctions.php';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bibliothèque</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/auth.css">
  <script src="assets/js/auth.js" defer></script>
</head>
<body>
  <header class="site-header">
    <nav class="nav">
      <a href="index.php">Accueil</a>
      <a href="livres.php">Livres</a>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="profil.php">Mon compte</a>
        <?php 
          // Afficher badge de notifications
          $overdueBorrows = getUserOverdueBorrows($_SESSION['user_id']);
          $overdueCount = count($overdueBorrows);
          if ($overdueCount > 0): 
        ?>
          <a href="notifications.php" class="nav-notifications">
            📬 Notifications
            <span class="badge badge-danger"><?php echo $overdueCount; ?></span>
          </a>
        <?php endif; ?>
        <?php if (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
          <a href="admin/dashboard.php">Admin</a>
        <?php endif; ?>
        <a href="logout.php">Se déconnecter</a>
      <?php else: ?>
        <a href="connexion.php">Connexion</a>
        <a href="inscription.php">Inscription</a>
      <?php endif; ?>
    </nav>
  </header>

  <main>
    <?php
    // Affichage des messages flash (success / error)
    if (!empty($_SESSION['flash_success'])) {
        echo '<div class="flash flash-success">' . e($_SESSION['flash_success']) . '</div>';
        unset($_SESSION['flash_success']);
    }
    if (!empty($_SESSION['flash_error'])) {
        echo '<div class="flash flash-error">' . e($_SESSION['flash_error']) . '</div>';
        unset($_SESSION['flash_error']);
    }
    ?>
