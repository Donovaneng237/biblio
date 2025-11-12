<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/fonctions.php';

// Vérifier connexion
if (empty($_SESSION['user_id'])) {
    $_SESSION['flash_error'] = 'Veuillez vous connecter pour accéder à votre profil.';
    redirect('connexion.php');
}

$userId = (int)$_SESSION['user_id'];
$pdo = getPDO();

// Traiter la modification du profil
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($nom) || empty($email)) {
        $errors[] = 'Tous les champs sont requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format d\'email invalide.';
    } else {
        // Vérifier que l'email n'existe pas ailleurs
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id != :id');
        $stmt->execute([':email' => $email, ':id' => $userId]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Cet email est déjà utilisé.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = :nom, email = :email WHERE id = :id');
        if ($stmt->execute([':nom' => $nom, ':email' => $email, ':id' => $userId])) {
            $_SESSION['user_name'] = $nom;
            $_SESSION['flash_success'] = 'Profil mis à jour avec succès.';
            redirect('profil.php');
        }
    }
}

// Récupérer utilisateur
$stmt = $pdo->prepare('SELECT id, nom, email, role, created_at FROM utilisateurs WHERE id = :id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer emprunts de l'utilisateur
$stmt2 = $pdo->prepare('SELECT e.*, l.titre, l.auteur FROM emprunts e LEFT JOIN livres l ON e.id_livre = l.id WHERE e.id_utilisateur = :id ORDER BY e.date_emprunt DESC');
$stmt2->execute([':id' => $userId]);
$emprunts = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Compter les emprunts actifs
$activeCount = count(array_filter($emprunts, fn($e) => !$e['rendu']));
$returnedCount = count($emprunts) - $activeCount;
?>

<main class="container">
  <h1>👤 Mon profil</h1>

  <!-- Statistiques personnelles -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 32px;">
    <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--blue); font-size: 2em; margin: 0;">📤 <?php echo $activeCount; ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0; font-size: 0.9em;">Emprunts actifs</p>
    </div>
    <div style="background: var(--card); border-left: 4px solid var(--accent); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--accent); font-size: 2em; margin: 0;">✅ <?php echo $returnedCount; ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0; font-size: 0.9em;">Livres retournés</p>
    </div>
    <div style="background: var(--card); border-left: 4px solid var(--blue); border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
      <h3 style="color: var(--blue); font-size: 1.5em; margin: 0;">🎖️ <?php echo ucfirst($user['role']); ?></h3>
      <p style="color: var(--muted); margin: 8px 0 0 0; font-size: 0.9em;">Statut</p>
    </div>
  </div>

  <hr style="margin: 32px 0; border: none; border-top: 1px solid var(--border);">

  <!-- Informations du profil -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 32px;">
    <!-- Infos utilisateur -->
    <div>
      <h2>ℹ️ Mes informations</h2>
      <div style="background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 20px;">
        <p style="margin-bottom: 12px;"><strong>Nom :</strong> <?php echo e($user['nom']); ?></p>
        <p style="margin-bottom: 12px;"><strong>Email :</strong> <?php echo e($user['email']); ?></p>
        <p style="margin-bottom: 12px;"><strong>Membre depuis :</strong> <?php echo format_date($user['created_at']); ?></p>
        <p><strong>Rôle :</strong> <span style="background: var(--blue); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 0.9em;"><?php echo e($user['role']); ?></span></p>
      </div>
    </div>

    <!-- Modifier profil -->
    <div>
      <h2>✏️ Modifier mon profil</h2>
      <?php if (!empty($errors)): ?>
        <ul class="errors">
          <?php foreach ($errors as $err): ?>
            <li><?php echo e($err); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <form method="post" style="background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 20px;">
        <div style="margin-bottom: 16px;">
          <label style="display: block; margin-bottom: 6px; font-weight: 600;">Nom</label>
          <input type="text" name="nom" value="<?php echo e($user['nom']); ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
        </div>
        <div style="margin-bottom: 16px;">
          <label style="display: block; margin-bottom: 6px; font-weight: 600;">Email</label>
          <input type="email" name="email" value="<?php echo e($user['email']); ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px;">
        </div>
        <button type="submit" style="background: var(--blue); color: #fff; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">💾 Enregistrer les modifications</button>
      </form>
    </div>
  </div>

  <hr style="margin: 32px 0; border: none; border-top: 1px solid var(--border);">

  <!-- Historique des emprunts -->
  <h2>📚 Historique des emprunts</h2>
  <?php if (empty($emprunts)): ?>
    <p style="color: var(--muted); padding: 20px; background: var(--card); border-radius: 8px;">Aucun emprunt pour l'instant. <a href="livres.php" style="color: var(--blue);">Explorez notre collection →</a></p>
  <?php else: ?>
    <table style="width: 100%;">
      <thead>
        <tr style="background: var(--bg); border-bottom: 2px solid var(--border);">
          <th style="text-align: left; padding: 12px;">📖 Livre</th>
          <th style="text-align: left; padding: 12px;">📅 Emprunt</th>
          <th style="text-align: left; padding: 12px;">Retour</th>
          <th style="text-align: left; padding: 12px;">Statut</th>
          <th style="text-align: left; padding: 12px;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($emprunts as $e): ?>
          <?php $daysOverdue = !$e['rendu'] ? getDaysOverdue($e['date_emprunt']) : 0; ?>
          <tr style="border-bottom: 1px solid var(--border); <?php echo $daysOverdue > 0 ? 'background: rgba(220, 53, 69, 0.05);' : ''; ?>">
            <td style="padding: 12px;">
              <strong><?php echo e($e['titre']); ?></strong><br>
              <small style="color: var(--muted);"><?php echo e($e['auteur']); ?></small>
            </td>
            <td style="padding: 12px;"><?php echo format_date($e['date_emprunt']); ?></td>
            <td style="padding: 12px;"><?php echo $e['rendu'] ? format_date($e['date_retour']) : '—'; ?></td>
            <td style="padding: 12px;">
              <?php if ($e['rendu']): ?>
                <span style="background: #c6f6d5; color: #22543d; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">✅ Retourné</span>
              <?php else: ?>
                <?php if ($daysOverdue > 0): ?>
                  <span style="background: #fed7d7; color: #742a2a; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">⚠️ Retard (<?php echo $daysOverdue; ?> j)</span>
                <?php else: ?>
                  <span style="background: #bee3f8; color: #2c5aa0; padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: 600;">📤 Actif</span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td style="padding: 12px;">
              <?php if (!$e['rendu']): ?>
                <form method="post" action="emprunt.php" style="display: inline;">
                  <input type="hidden" name="action" value="return">
                  <input type="hidden" name="book_id" value="<?php echo (int)$e['id_livre']; ?>">
                  <button type="submit" style="padding: 6px 12px; background: var(--blue); color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85em; font-weight: 600;">Retourner</button>
                </form>
              <?php else: ?>
                <span style="color: var(--muted); font-size: 0.85em;">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
