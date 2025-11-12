<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/fonctions.php';

// Récupérer les catégories
$pdo = getPDO();
$categories = $pdo->query("SELECT DISTINCT categorie FROM livres WHERE categorie IS NOT NULL AND categorie != '' ORDER BY categorie")->fetchAll(PDO::FETCH_COLUMN);

// Paramètres de pagination et filtres
$perPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'titre';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$author = isset($_GET['author']) ? trim($_GET['author']) : '';
$year = isset($_GET['year']) ? (int)$_GET['year'] : 0;

$total = 0;
$books = [];
try {
    // Construire la requête avec tous les filtres
    $pdo2 = getPDO();
    $params = [];
    $sql = "SELECT * FROM livres WHERE 1=1";
    
    if ($search) {
        $sql .= " AND (titre LIKE :s OR auteur LIKE :s OR categorie LIKE :s)";
        $params[':s'] = '%' . $search . '%';
    }
    if ($category) {
        $sql .= " AND categorie = :cat";
        $params[':cat'] = $category;
    }
    if ($author) {
        $sql .= " AND auteur LIKE :aut";
        $params[':aut'] = '%' . $author . '%';
    }
    if ($year > 0) {
        $sql .= " AND annee_publication = :year";
        $params[':year'] = $year;
    }

    // Compter total
    $countStmt = $pdo2->prepare(str_replace("SELECT *", "SELECT COUNT(*)", $sql));
    foreach ($params as $k => $v) {
        $countStmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $countStmt->execute();
    $total = (int)$countStmt->fetchColumn();

    // Paginer et trier
    $offset = ($page - 1) * $perPage;
    $allowed = ['titre', 'annee_publication', 'auteur'];
    $orderBy = in_array($sort, $allowed) ? $sort : 'titre';
    $sql .= " ORDER BY " . $orderBy . " ASC LIMIT :lim OFFSET :off";

    $stmt = $pdo2->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = $e->getMessage();
}

$totalPages = ceil($total / $perPage);
?>

<main class="container">
  <h1>📚 Liste des livres</h1>

  <!-- Formulaire de recherche avancée (collapsible) -->
  <details style="background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 16px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
    <summary style="cursor: pointer; font-weight: 600; color: var(--blue); font-size: 1.05em;">🔍 Filtres avancés</summary>
    <form method="get" style="margin-top: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
      <div>
        <label style="display: block; margin-bottom: 6px; font-weight: 600;">Recherche</label>
        <input type="text" name="q" placeholder="Titre, auteur, catégorie..." value="<?php echo e($search); ?>" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
      </div>

      <div>
        <label style="display: block; margin-bottom: 6px; font-weight: 600;">Catégorie</label>
        <select name="category" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
          <option value="">Toutes les catégories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?php echo e($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>><?php echo e($cat); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label style="display: block; margin-bottom: 6px; font-weight: 600;">Auteur</label>
        <input type="text" name="author" placeholder="Nom de l'auteur..." value="<?php echo e($author); ?>" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
      </div>

      <div>
        <label style="display: block; margin-bottom: 6px; font-weight: 600;">Année</label>
        <input type="number" name="year" placeholder="Ex: 2020" value="<?php echo $year ? $year : ''; ?>" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
      </div>

      <div>
        <label style="display: block; margin-bottom: 6px; font-weight: 600;">Trier par</label>
        <select name="sort" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
          <option value="titre" <?php echo $sort === 'titre' ? 'selected' : ''; ?>>Titre (A-Z)</option>
          <option value="auteur" <?php echo $sort === 'auteur' ? 'selected' : ''; ?>>Auteur (A-Z)</option>
          <option value="annee_publication" <?php echo $sort === 'annee_publication' ? 'selected' : ''; ?>>Année (récents)</option>
        </select>
      </div>

      <div style="display: flex; gap: 12px; align-items: flex-end;">
        <button type="submit" style="flex: 1; padding: 10px 12px; background: var(--blue); color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">🔎 Rechercher</button>
        <a href="livres.php" style="padding: 10px 12px; background: var(--border); color: var(--text-dark); border-radius: 6px; text-decoration: none; font-weight: 600; text-align: center;">↻ Réinitialiser</a>
      </div>
    </form>
  </details>

  <!-- Résultats -->
  <p style="color: var(--muted); margin-bottom: 16px;">
    <?php echo $total; ?> livre(s) trouvé(s)
    <?php if ($search || $category || $author || $year): ?>
      — <strong>Filtres actifs</strong>
    <?php endif; ?>
  </p>

  <?php if (!empty($error)): ?>
    <div class="error">Erreur : <?php echo e($error); ?></div>
  <?php endif; ?>

  <?php if (empty($books)): ?>
    <p style="background: var(--card); border-radius: 8px; padding: 20px; color: var(--muted); text-align: center;">Aucun livre trouvé avec ces critères.</p>
  <?php else: ?>
    <ul class="book-list">
      <?php foreach ($books as $b): ?>
        <li>
          <img src="<?php echo getBookCoverUrl($b); ?>" alt="<?php echo e($b['titre']); ?>" style="width: 100%; height: 180px; object-fit: cover; border-radius: 6px; margin-bottom: 12px; background: var(--border);">
          <h3><?php echo e($b['titre']); ?></h3>
          <p><strong><?php echo e($b['auteur']); ?></strong></p>
          <p style="color: var(--muted); font-size: 0.9em;">
            <?php echo e($b['categorie'] ?? 'Sans catégorie'); ?>
            <?php echo $b['annee_publication'] ? '• ' . $b['annee_publication'] : ''; ?>
          </p>
          <p style="margin-top: 8px;">
            <?php echo $b['disponible'] ? '<span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">✅ Disponible</span>' : '<span style="background: #fed7d7; color: #742a2a; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">📤 Emprunté</span>'; ?>
          </p>
          <a href="details.php?id=<?php echo (int)$b['id']; ?>" style="margin-top: auto;">Voir le détail</a>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php
      $totalPages = max(1, (int)ceil($total / $perPage));
      $baseArgs = [];
      if ($search !== '') $baseArgs['q'] = $search;
      if ($sort !== '') $baseArgs['sort'] = $sort;
    ?>

    <nav class="pagination">
      <?php if ($page > 1):
        $prevArgs = array_merge($baseArgs, ['page' => $page - 1]);
      ?>
        <a href="?<?php echo http_build_query($prevArgs); ?>">« Précédent</a>
      <?php endif; ?>

      <span>Page <?php echo $page; ?> / <?php echo $totalPages; ?></span>

      <?php if ($page < $totalPages):
        $nextArgs = array_merge($baseArgs, ['page' => $page + 1]);
      ?>
        <a href="?<?php echo http_build_query($nextArgs); ?>">Suivant »</a>
      <?php endif; ?>
    </nav>

  <?php endif; ?>

</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
