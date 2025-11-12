<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/fonctions.php';

// Récupérer les statistiques
$pdo = getPDO();
$totalBooks = $pdo->query("SELECT COUNT(*) FROM livres")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$totalBorrows = $pdo->query("SELECT COUNT(*) FROM emprunts WHERE rendu = 0")->fetchColumn();

// Récupérer les derniers livres ajoutés
$recentBooks = $pdo->query("SELECT * FROM livres ORDER BY created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les catégories
$categories = $pdo->query("SELECT DISTINCT categorie FROM livres WHERE categorie IS NOT NULL AND categorie != '' ORDER BY categorie")->fetchAll(PDO::FETCH_COLUMN);
?>

<main class="container">
  <!-- Hero Section -->
  <section style="background: linear-gradient(135deg, var(--blue-dark) 0%, var(--blue) 100%); color: #fff; border-radius: 12px; padding: 60px 30px; text-align: center; margin-bottom: 40px; box-shadow: 0 8px 24px rgba(44, 90, 160, 0.2);">
    <h1 style="font-size: 2.5em; margin: 0 0 16px 0; color: #fff;">📚 Bibliothèque Papyrus</h1>
    <p style="font-size: 1.2em; margin: 0 0 24px 0; opacity: 0.95;">Découvrez notre collection de livres et empruntez gratuitement</p>
    <a href="livres.php" style="display: inline-block; background: var(--accent); color: var(--blue-dark); padding: 14px 32px; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s; box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);">🔍 Parcourir la collection</a>
  </section>

  <!-- Statistiques -->
  <section style="margin-bottom: 40px;">
    <h2 style="text-align: center; margin-bottom: 24px;">📊 Nos chiffres</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;">
      <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="color: var(--blue); font-size: 2.5em; margin: 0;">📚 <?php echo $totalBooks; ?></h3>
        <p style="color: var(--muted); margin: 8px 0 0 0; font-size: 0.95em;">Livres disponibles</p>
      </div>
      <div style="background: var(--card); border-left: 4px solid var(--accent); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="color: var(--accent); font-size: 2.5em; margin: 0;">👥 <?php echo $totalUsers; ?></h3>
        <p style="color: var(--muted); margin: 8px 0 0 0; font-size: 0.95em;">Lecteurs actifs</p>
      </div>
      <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <h3 style="color: var(--blue); font-size: 2.5em; margin: 0;">📤 <?php echo $totalBorrows; ?></h3>
        <p style="color: var(--muted); margin: 8px 0 0 0; font-size: 0.95em;">Emprunts actifs</p>
      </div>
    </div>
  </section>

  <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">

  <!-- Catégories -->
  <?php if (!empty($categories)): ?>
    <section style="margin-bottom: 40px;">
      <h2 style="margin-bottom: 24px;">🏷️ Catégories</h2>
      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 12px;">
        <?php foreach ($categories as $cat): ?>
          <a href="livres.php?search=<?php echo urlencode($cat); ?>" style="display: block; padding: 16px; background: var(--card); border: 2px solid var(--blue); border-radius: 8px; text-align: center; text-decoration: none; color: var(--blue); font-weight: 600; transition: all 0.2s;">
            <?php echo e($cat); ?>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">
  <?php endif; ?>

  <!-- Derniers livres -->
  <?php if (!empty($recentBooks)): ?>
    <section style="margin-bottom: 40px;">
      <h2 style="margin-bottom: 24px;">✨ Derniers arrivages</h2>
      <ul class="book-list">
        <?php foreach ($recentBooks as $book): ?>
          <li>
            <img src="<?php echo getBookCoverUrl($book); ?>" alt="<?php echo e($book['titre']); ?>" style="width: 100%; height: 180px; object-fit: cover; border-radius: 6px; margin-bottom: 12px; background: var(--border);">
            <h3><?php echo e($book['titre']); ?></h3>
            <p><strong><?php echo e($book['auteur']); ?></strong></p>
            <p style="color: var(--muted); font-size: 0.9em;">
              <?php echo e($book['categorie'] ?? 'Sans catégorie'); ?> 
              <?php echo $book['annee_publication'] ? '• ' . $book['annee_publication'] : ''; ?>
            </p>
            <a href="details.php?id=<?php echo $book['id']; ?>" style="margin-top: auto;">Voir le détail</a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">

  <!-- CTA Section -->
  <section style="background: linear-gradient(135deg, var(--accent) 0%, #e6c547 100%); border-radius: 12px; padding: 40px; text-align: center; box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2);">
    <h2 style="color: var(--blue-dark); margin: 0 0 16px 0;">Prêt à explorer ?</h2>
    <p style="color: var(--blue-dark); font-size: 1.05em; margin: 0 0 20px 0;">Créez un compte ou connectez-vous pour commencer à emprunter des livres</p>
    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
      <?php if (empty($_SESSION['user_id'])): ?>
        <a href="inscription.php" style="display: inline-block; background: var(--blue); color: #fff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s;">📝 S'inscrire</a>
        <a href="connexion.php" style="display: inline-block; background: #fff; color: var(--blue); padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s;">🔑 Se connecter</a>
      <?php else: ?>
        <a href="livres.php" style="display: inline-block; background: var(--blue); color: #fff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s;">📚 Aller à la collection</a>
        <a href="profil.php" style="display: inline-block; background: #fff; color: var(--blue); padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: 600; transition: all 0.2s;">👤 Mon profil</a>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
