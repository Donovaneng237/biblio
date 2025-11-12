<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/fonctions.php';

requireAdmin('../connexion.php');

$pdo = getPDO();
$action = $_GET['action'] ?? null;

// Traiter les actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? null;
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($post_action === 'change_role') {
        $new_role = $_POST['new_role'] ?? '';
        if ($new_role && $user_id !== $_SESSION['user_id']) { // Ne pas modifier son propre rôle
            if (changeUserRole($user_id, $new_role)) {
                $_SESSION['flash_success'] = 'Rôle de l\'utilisateur modifié avec succès.';
            } else {
                $_SESSION['flash_error'] = 'Erreur lors de la modification du rôle.';
            }
        } else {
            $_SESSION['flash_error'] = 'Vous ne pouvez pas modifier votre propre rôle.';
        }
    } elseif ($post_action === 'delete_user' && $user_id !== $_SESSION['user_id']) {
        if (deleteUser($user_id)) {
            $_SESSION['flash_success'] = 'Utilisateur supprimé avec succès.';
        } else {
            $_SESSION['flash_error'] = 'Erreur lors de la suppression de l\'utilisateur.';
        }
    }
    redirect('gestion_utilisateurs.php');
}

// Récupérer les utilisateurs
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$users = getAllUsers($perPage, $offset);
$total = countUsers();
$totalPages = ceil($total / $perPage);
?>

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <h1>👥 Gestion des utilisateurs</h1>
  <p>Total : <strong><?php echo $total; ?></strong> utilisateur(s)</p>

  <?php if (empty($users)): ?>
    <p style="color: var(--muted); margin-top: 20px;">Aucun utilisateur trouvé.</p>
  <?php else: ?>
    <table style="margin-top: 20px;">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nom</th>
          <th>Email</th>
          <th>Rôle</th>
          <th>Inscrit le</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $user): ?>
          <tr>
            <td><?php echo e($user['id']); ?></td>
            <td><?php echo e($user['nom']); ?></td>
            <td><?php echo e($user['email']); ?></td>
            <td>
              <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                <select name="new_role" onchange="this.form.submit()" style="padding: 4px 8px; border-radius: 4px;">
                  <option value="membre" <?php echo $user['role'] === 'membre' ? 'selected' : ''; ?>>Membre</option>
                  <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
              </form>
            </td>
            <td><?php echo format_date($user['created_at']); ?></td>
            <td>
              <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                <form method="POST" style="display: inline;">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                  <button type="submit" class="btn-delete" data-confirm="Supprimer cet utilisateur ? Cette action est irréversible." style="padding: 6px 12px; font-size: 0.85em;">Supprimer</button>
                </form>
              <?php else: ?>
                <span style="color: var(--muted); font-size: 0.9em;">Vous (actuel)</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
      <div class="pagination" style="margin-top: 20px;">
        <?php if ($page > 1): ?>
          <a href="?page=1">« Première</a>
          <a href="?page=<?php echo $page - 1; ?>">‹ Précédent</a>
        <?php endif; ?>

        <?php
          $start = max(1, $page - 2);
          $end = min($totalPages, $page + 2);
          for ($i = $start; $i <= $end; $i++):
        ?>
          <?php if ($i === $page): ?>
            <span><?php echo $i; ?></span>
          <?php else: ?>
            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="?page=<?php echo $page + 1; ?>">Suivant ›</a>
          <a href="?page=<?php echo $totalPages; ?>">Dernière »</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
