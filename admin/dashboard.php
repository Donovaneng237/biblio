<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/fonctions.php';

// Protection admin
requireAdmin('../connexion.php');

// Récupérer quelques statistiques
$pdo = getPDO();
$totalBooks = $pdo->query("SELECT COUNT(*) FROM livres")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$totalBorrows = $pdo->query("SELECT COUNT(*) FROM emprunts WHERE rendu = 0")->fetchColumn();
$adminCount = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'admin'")->fetchColumn();
$overdueCount = $pdo->query("SELECT COUNT(*) FROM emprunts WHERE rendu = 0 AND DATE_ADD(date_emprunt, INTERVAL 14 DAY) < CURDATE()")->fetchColumn();
?>

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <h1> Tableau de bord administrateur</h1>
  <p style="margin-bottom: 24px; color: var(--muted);">Bienvenue <strong><?php echo e($_SESSION['user_name']); ?></strong> ! Gérez votre bibliothèque depuis ici.</p>

  <!-- Alertes importantes -->
  <?php if ($overdueCount > 0): ?>
    <div style="background: #fed7d7; border-left: 4px solid #c53030; border-radius: 6px; padding: 16px; margin-bottom: 24px;">
      <h3 style="color: #742a2a; margin: 0 0 8px 0;">⚠️ <?php echo $overdueCount; ?> emprunt(s) en retard</h3>
      <p style="color: #742a2a; margin: 0;"><a href="gestion_emprunts.php?filter=active" style="color: #c53030; text-decoration: underline;">Voir les détails →</a></p>
    </div>
  <?php endif; ?>

  <!-- Statistiques -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 32px;">
    <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--blue); font-size: 2em; margin: 0;">📚 <?php echo $totalBooks; ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0;">Livres en collection</p>
    </div>
    <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--blue); font-size: 2em; margin: 0;">👥 <?php echo $totalUsers; ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0;">Utilisateurs inscrits</p>
    </div>
    <div style="background: var(--card); border-left: 4px solid var(--accent); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--accent); font-size: 2em; margin: 0;">📤 <?php echo $totalBorrows; ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0;">Emprunts actifs</p>
    </div>
    <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--blue); font-size: 2em; margin: 0;">🔑 <?php echo $adminCount; ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0;">Administrateurs</p>
    </div>
  </div>

  <hr style="margin: 32px 0; border: none; border-top: 1px solid var(--border);">

  <h2> Actions rapides</h2>
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px;">
    <a href="ajout_livre.php" style="display: flex; align-items: center; gap: 10px; padding: 14px; background: var(--accent); color: var(--blue-dark); border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s; box-shadow: 0 2px 6px rgba(212,175,55,0.2);">
       Ajouter un livre
    </a>
    <a href="gestion_emprunts.php?filter=active" style="display: flex; align-items: center; gap: 10px; padding: 14px; background: var(--blue); color: #fff; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s; box-shadow: 0 2px 6px rgba(44, 90, 160, 0.2);">
       Voir les emprunts
    </a>
    <a href="gestion_utilisateurs.php" style="display: flex; align-items: center; gap: 10px; padding: 14px; background: var(--blue); color: #fff; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s; box-shadow: 0 2px 6px rgba(44, 90, 160, 0.2);">
       Gérer les utilisateurs
    </a>
  </div>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
