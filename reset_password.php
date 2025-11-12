<?php
require_once __DIR__ . '/includes/header.php';

$errors = [];
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
if (!$token) {
    $_SESSION['flash_error'] = 'Jeton invalide.';
    redirect('connexion.php');
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT pr.id as pr_id, pr.user_id, pr.expires_at, u.nom FROM password_resets pr JOIN utilisateurs u ON pr.user_id = u.id WHERE pr.token = :t');
$stmt->execute([':t' => $token]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    $_SESSION['flash_error'] = 'Jeton introuvable.';
    redirect('connexion.php');
}

if (new DateTime() > new DateTime($row['expires_at'])) {
    $_SESSION['flash_error'] = 'Le lien de réinitialisation a expiré.';
    redirect('connexion.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        $errors[] = 'Requête invalide (CSRF).';
    } else {
        $pass = $_POST['mot_de_passe'] ?? '';
        $pass2 = $_POST['mot_de_passe_confirm'] ?? '';
        if ($pass === '' || strlen($pass) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($pass !== $pass2) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $u = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :p WHERE id = :id');
            $u->execute([':p' => $hash, ':id' => $row['user_id']]);
            // Supprimer le token utilisé
            $d = $pdo->prepare('DELETE FROM password_resets WHERE id = :id');
            $d->execute([':id' => $row['pr_id']]);
            $_SESSION['flash_success'] = 'Mot de passe réinitialisé. Vous pouvez maintenant vous connecter.';
            redirect('connexion.php');
        }
    }
}
?>

<main class="auth-page">
  <div class="auth-card" role="main" aria-labelledby="rp-title">
    <div class="auth-brand">
      <?php echo getSvgIcon('lock', 32, ''); ?>
      <h1>Réinitialiser le mot de passe</h1>
    </div>
    <h2 class="auth-title" id="rp-title">Choisissez un nouveau mot de passe</h2>

    <?php if (!empty($errors)): ?>
      <div class="errors" role="alert">
        <ul>
          <?php foreach ($errors as $err): ?>
            <li><?php echo e($err); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?php echo csrfInput(); ?>
      <input type="hidden" name="token" value="<?php echo e($token); ?>">

      <div class="input-group input-with-icon">
        <label for="mot_de_passe">Nouveau mot de passe</label>
        <span class="input-icon"><?php echo getSvgIcon('lock', 16); ?></span>
        <input id="mot_de_passe" type="password" name="mot_de_passe" required>
      </div>

      <div class="input-group input-with-icon">
        <label for="mot_de_passe_confirm">Confirmer le mot de passe</label>
        <span class="input-icon"><?php echo getSvgIcon('lock', 16); ?></span>
        <input id="mot_de_passe_confirm" type="password" name="mot_de_passe_confirm" required>
      </div>

      <div class="form-actions">
        <button type="submit">Réinitialiser</button>
        <div class="auth-aux"><a href="connexion.php">Retour à la connexion</a></div>
      </div>
    </form>
  </div>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
