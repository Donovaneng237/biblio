<?php
/**
 * Sidebar de navigation admin
 * À inclure dans les pages admin après le header classique
 */

// Déterminer la page actuelle
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<div class="admin-wrapper">
  <aside class="admin-sidebar">
    <div class="sidebar-header">
      <h3 style="color: var(--accent); margin: 0; font-size: 1.2em;">🛠️ Admin</h3>
      <p style="margin: 4px 0 0 0; font-size: 0.85em; color: var(--muted);">Papyrus</p>
    </div>

    <nav class="sidebar-nav">
      <a href="dashboard.php" class="nav-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
        📊 Tableau de bord
      </a>

      <div class="nav-section">
        <h4 style="color: var(--text-dark); font-size: 0.9em; margin: 16px 0 8px 0; padding: 0 12px; text-transform: uppercase; letter-spacing: 0.5px;">Bibliothèque</h4>
        <a href="gestion_livres.php" class="nav-item <?php echo $currentPage === 'gestion_livres.php' ? 'active' : ''; ?>">
          📚 Tous les livres
        </a>
        <a href="ajout_livre.php" class="nav-item <?php echo $currentPage === 'ajout_livre.php' ? 'active' : ''; ?>">
          ➕ Ajouter un livre
        </a>
      </div>

      <div class="nav-section">
        <h4 style="color: var(--text-dark); font-size: 0.9em; margin: 16px 0 8px 0; padding: 0 12px; text-transform: uppercase; letter-spacing: 0.5px;">Gestion</h4>
        <a href="gestion_emprunts.php" class="nav-item <?php echo $currentPage === 'gestion_emprunts.php' ? 'active' : ''; ?>">
          📅 Emprunts
        </a>
        <a href="gestion_utilisateurs.php" class="nav-item <?php echo $currentPage === 'gestion_utilisateurs.php' ? 'active' : ''; ?>">
          👥 Utilisateurs
        </a>
        <a href="notifications.php" class="nav-item <?php echo $currentPage === 'notifications.php' ? 'active' : ''; ?>">
          📬 Notifications
        </a>
      </div>

      <div class="nav-section">
        <h4 style="color: var(--text-dark); font-size: 0.9em; margin: 16px 0 8px 0; padding: 0 12px; text-transform: uppercase; letter-spacing: 0.5px;">Autre</h4>
        <a href="../index.php" class="nav-item">
          🏠 Retour au site
        </a>
      </div>
    </nav>

    <div class="sidebar-footer">
      <p style="color: var(--muted); font-size: 0.85em; margin: 0; padding: 0 12px;">
        Connecté en tant que <strong><?php echo e($_SESSION['user_name'] ?? 'Admin'); ?></strong>
      </p>
    </div>
  </aside>

  <main class="admin-content">
