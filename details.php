
<?php
require_once __DIR__ . '/includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$book = null;
$error = null;
$userId = $_SESSION['user_id'] ?? null;
$userRole = $_SESSION['user_role'] ?? null; // 'admin' or 'membre'

if ($id > 0) {
    try {
        $book = getBookById($id);
        if (!$book) {
            $error = 'Livre introuvable.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<main class="container">
  <h2>Détails du livre</h2>

  <?php if ($error): ?>
    <div class="error"><?php echo e($error); ?></div>
  <?php elseif (!$book): ?>
    <p>Aucun livre sélectionné.</p>
  <?php else: ?>
    <article class="book-detail">
      <img src="<?php echo getBookCoverUrl($book); ?>" alt="<?php echo e($book['titre']); ?>" style="max-width: 250px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
      <h3><?php echo e($book['titre']); ?></h3>
      <p><strong>Auteur :</strong> <?php echo e($book['auteur']); ?></p>
      <p><strong>Catégorie :</strong> <?php echo e($book['categorie']); ?></p>
      <p><strong>Année :</strong> <?php echo e($book['annee_publication']); ?></p>
      <p><strong>Disponibilité :</strong>
        <?php echo $book['disponible'] ? '<span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-weight: 600;">✅ Disponible</span>' : '<span style="background: #fed7d7; color: #742a2a; padding: 4px 8px; border-radius: 4px; font-weight: 600;">📤 Emprunté</span>'; ?>
      </p>

      <?php
        // Emprunt actif (s'il existe)
        $active = getActiveEmpruntByBook($book['id']);
      ?>

      <?php if ($book['disponible']): ?>
        <?php if ($userId): ?>
          <form method="post" action="emprunt.php">
            <input type="hidden" name="action" value="borrow">
            <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
            <button type="submit">Emprunter ce livre</button>
          </form>
        <?php else: ?>
          <p>Vous devez <a href="connexion.php">vous connecter</a> pour emprunter.</p>
        <?php endif; ?>

      <?php else: ?>
        <?php if ($userId && $active && $active['id_utilisateur'] == $userId): ?>
          <form method="post" action="emprunt.php">
            <input type="hidden" name="action" value="return">
            <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
            <button type="submit">Retourner ce livre</button>
          </form>
        <?php elseif ($userRole === 'admin'): ?>
          <form method="post" action="emprunt.php">
            <input type="hidden" name="action" value="return">
            <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
            <button type="submit">Marquer comme rendu (admin)</button>
          </form>
        <?php else: ?>
          <p>Ce livre est actuellement emprunté.</p>
        <?php endif; ?>
      <?php endif; ?>

    </article>
  <?php endif; ?>

</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
