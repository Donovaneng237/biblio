<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/fonctions.php';
requireAdmin('../connexion.php');

$pdo = getPDO();

// Suppression via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        // Supprimer l'image associée si existe
        $b = getBookById($id);
        if ($b && !empty($b['image'])) {
            $p = __DIR__ . '/../assets/images/' . $b['image'];
            if (file_exists($p)) @unlink($p);
        }
        deleteBook($id);
        $_SESSION['flash_success'] = 'Livre supprimé.';
        redirect('gestion_livres.php');
    }
}

$stmt = $pdo->query('SELECT * FROM livres ORDER BY titre');
$books = $stmt->fetchAll();
?>

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <h1>📚 Gestion des livres</h1>
  <p><a href="ajout_livre.php" style="color: var(--blue); font-weight: 600;">➕ Ajouter un nouveau livre</a></p>

  <?php if (empty($books)): ?>
    <p>Aucun livre en base.</p>
  <?php else: ?>
    <table>
      <thead><tr><th>ID</th><th>Titre</th><th>Auteur</th><th>Catégorie</th><th>Année</th><th>Disponibilité</th><th>Image</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($books as $b): ?>
          <tr>
            <td><?php echo (int)$b['id']; ?></td>
            <td><?php echo e($b['titre']); ?></td>
            <td><?php echo e($b['auteur']); ?></td>
            <td><?php echo e($b['categorie']); ?></td>
            <td><?php echo e($b['annee_publication']); ?></td>
            <td><?php echo $b['disponible'] ? 'Oui' : 'Non'; ?></td>
            <td><?php if (!empty($b['image'])): ?><img src="../assets/images/<?php echo e($b['image']); ?>" alt="" style="max-height: 50px; border-radius: 4px;"><?php else: ?><img src="<?php echo getBookCoverPlaceholder($b['titre'], $b['categorie']); ?>" alt="" style="max-height: 50px; border-radius: 4px;"><?php endif; ?></td>
            <td>
              <a href="edit_livre.php?id=<?php echo (int)$b['id']; ?>">Éditer</a>
              <form method="post" style="display:inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                <button type="submit" data-confirm="Êtes-vous sûr de supprimer ce livre ? Cette action est irréversible.">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
