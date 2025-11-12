<?php
require_once __DIR__ . '/includes/header.php';

// Actions: borrow, return
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $bookId = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
  $userId = $_SESSION['user_id'] ?? null;
  $userRole = $_SESSION['user_role'] ?? null;

  try {
    if ($action === 'borrow') {
      if (!$userId) throw new Exception('Vous devez être connecté pour emprunter.');
      borrowBook($bookId, $userId);
      $_SESSION['flash_success'] = 'Emprunt effectué.';
    } elseif ($action === 'return') {
      // Si admin, allow returning any emprunt; sinon only user's own emprunt
      $uid = $userRole === 'admin' ? null : $userId;
      returnBookByBookId($bookId, $uid);
      $_SESSION['flash_success'] = 'Livre marqué comme retourné.';
    } else {
      throw new Exception('Action inconnue.');
    }
  } catch (Exception $e) {
    $_SESSION['flash_error'] = $e->getMessage();
  }

  // Rediriger vers la page de détail
  redirect('details.php?id=' . $bookId);
}

// Si non POST, afficher page informative
?>

<main class="container">
  <h2>Gestion des emprunts</h2>
  <p>Accès direct non autorisé. Utilisez les formulaires de la page livre.</p>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
