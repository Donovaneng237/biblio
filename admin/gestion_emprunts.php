<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/fonctions.php';

requireAdmin('../connexion.php');

$pdo = getPDO();
$action = $_GET['action'] ?? null;
$filter = $_GET['filter'] ?? 'all'; // all, active, returned

// Traiter les actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? null;
    $borrow_id = (int)($_POST['borrow_id'] ?? 0);

    if ($post_action === 'mark_returned') {
        if (markBorrowAsReturned($borrow_id)) {
            $_SESSION['flash_success'] = 'Emprunt marqué comme retourné.';
        } else {
            $_SESSION['flash_error'] = 'Erreur lors de la mise à jour de l\'emprunt.';
        }
    }
    redirect('gestion_emprunts.php?filter=' . urlencode($filter));
}

// Récupérer les emprunts
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$borrows = getAllBorrows($perPage, $offset, $filter);
$total = countBorrows($filter);
$totalPages = ceil($total / $perPage);
?>

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <h1>📅 Gestion des emprunts</h1>
  
  <!-- Filtres -->
  <div style="margin-bottom: 20px; display: flex; gap: 12px; flex-wrap: wrap;">
    <a href="?filter=all" style="padding: 8px 14px; background: <?php echo $filter === 'all' ? 'var(--blue)' : 'var(--border)'; ?>; color: <?php echo $filter === 'all' ? '#fff' : 'var(--text-dark)'; ?>; border-radius: 4px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
      📋 Tous (<?php echo countBorrows('all'); ?>)
    </a>
    <a href="?filter=active" style="padding: 8px 14px; background: <?php echo $filter === 'active' ? 'var(--blue)' : 'var(--border)'; ?>; color: <?php echo $filter === 'active' ? '#fff' : 'var(--text-dark)'; ?>; border-radius: 4px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
      📤 Actifs (<?php echo countBorrows('active'); ?>)
    </a>
    <a href="?filter=returned" style="padding: 8px 14px; background: <?php echo $filter === 'returned' ? 'var(--blue)' : 'var(--border)'; ?>; color: <?php echo $filter === 'returned' ? '#fff' : 'var(--text-dark)'; ?>; border-radius: 4px; text-decoration: none; font-weight: 600; transition: all 0.2s;">
      ✅ Retournés (<?php echo countBorrows('returned'); ?>)
    </a>
  </div>

  <?php if (empty($borrows)): ?>
    <p style="color: var(--muted); margin-top: 20px;">Aucun emprunt trouvé.</p>
  <?php else: ?>
    <table style="margin-top: 20px;">
      <thead>
        <tr>
          <th>ID</th>
          <th>Livre</th>
          <th>Utilisateur</th>
          <th>Emprunté le</th>
          <th>Retourné le</th>
          <th>Statut</th>
          <th>Retard</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($borrows as $borrow): ?>
          <?php 
            $daysOverdue = $borrow['rendu'] ? 0 : getDaysOverdue($borrow['date_emprunt']);
            $isOverdue = $daysOverdue > 0;
          ?>
          <tr style="<?php echo $isOverdue ? 'background: rgba(220, 53, 69, 0.05);' : ''; ?>">
            <td><?php echo e($borrow['id']); ?></td>
            <td><strong><?php echo e($borrow['livre_titre']); ?></strong></td>
            <td><?php echo e($borrow['user_nom']); ?> <br><small style="color: var(--muted);"><?php echo e($borrow['user_email']); ?></small></td>
            <td><?php echo format_date($borrow['date_emprunt']); ?></td>
            <td><?php echo $borrow['rendu'] ? format_date($borrow['date_retour']) : '—'; ?></td>
            <td>
              <?php if ($borrow['rendu']): ?>
                <span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">✅ Retourné</span>
              <?php else: ?>
                <span style="background: #bee3f8; color: #2c5aa0; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">📤 Actif</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!$borrow['rendu']): ?>
                <?php if ($isOverdue): ?>
                  <span style="background: #fed7d7; color: #742a2a; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">⚠️ <?php echo $daysOverdue; ?> j</span>
                <?php else: ?>
                  <span style="color: var(--muted); font-size: 0.85em;">—</span>
                <?php endif; ?>
              <?php else: ?>
                <span style="color: var(--muted); font-size: 0.85em;">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!$borrow['rendu']): ?>
                <form method="POST" style="display: inline;">
                  <input type="hidden" name="action" value="mark_returned">
                  <input type="hidden" name="borrow_id" value="<?php echo $borrow['id']; ?>">
                  <button type="submit" style="padding: 6px 12px; font-size: 0.85em; background: var(--blue); color: #fff; border: none; border-radius: 4px; cursor: pointer; transition: all 0.2s;">
                    ✓ Retourné
                  </button>
                </form>
              <?php else: ?>
                <span style="color: var(--muted); font-size: 0.85em;">—</span>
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
          <a href="?filter=<?php echo urlencode($filter); ?>&page=1">« Première</a>
          <a href="?filter=<?php echo urlencode($filter); ?>&page=<?php echo $page - 1; ?>">‹ Précédent</a>
        <?php endif; ?>

        <?php
          $start = max(1, $page - 2);
          $end = min($totalPages, $page + 2);
          for ($i = $start; $i <= $end; $i++):
        ?>
          <?php if ($i === $page): ?>
            <span><?php echo $i; ?></span>
          <?php else: ?>
            <a href="?filter=<?php echo urlencode($filter); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <a href="?filter=<?php echo urlencode($filter); ?>&page=<?php echo $page + 1; ?>">Suivant ›</a>
          <a href="?filter=<?php echo urlencode($filter); ?>&page=<?php echo $totalPages; ?>">Dernière »</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <hr style="margin: 32px 0; border: none; border-top: 1px solid var(--border);">
  <h3>ℹ️ Informations</h3>
  <ul style="list-style: none; padding: 0; color: var(--muted);">
    <li>• <strong>Période d'emprunt :</strong> 14 jours</li>
    <li>• <strong>Retard :</strong> Au-delà de 14 jours, l'emprunt est marqué en retard (⚠️)</li>
    <li>• <strong>Retourné :</strong> Marquer comme retourné réactive la disponibilité du livre</li>
  </ul>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
