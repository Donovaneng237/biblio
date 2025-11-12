<?php
require_once __DIR__ . '/includes/header.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        $errors[] = 'Requête invalide (CSRF).';
    } else {
        $email = trim($_POST['email'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide.';
        } else {
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT id, nom FROM utilisateurs WHERE email = :e');
            $stmt->execute([':e' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                // Pour éviter la fuite d'existence d'email, répondre comme si envoyé
                $_SESSION['flash_success'] = 'Si l’adresse existe, un email de réinitialisation a été envoyé.';
                redirect('connexion.php');
            }

            // Générer token et l'enregistrer
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 heure

            $ins = $pdo->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (:uid, :token, :exp)');
            $ins->execute([':uid' => $user['id'], ':token' => $token, ':exp' => $expires]);

            // Préparer email
            $link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . 
                    $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/reset_password.php?token=' . $token;
            $to = $email;
            $subject = 'Réinitialisation du mot de passe - Bibliothèque Papyrus';
            $html = "<p>Bonjour " . e($user['nom']) . ",</p>";
            $html .= "<p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous (valable 1 heure) :</p>";
            $html .= "<p><a href=\"$link\">Réinitialiser mon mot de passe</a></p>";
            $html .= "<p>Si vous n'avez pas demandé ce mail, ignorez-le.</p>";
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: no-reply@papyrus.local\r\n";
            @mail($to, $subject, $html, $headers);

            $_SESSION['flash_success'] = 'Si l’adresse existe, un email de réinitialisation a été envoyé.';
            redirect('connexion.php');
        }
    }
}
?>

<main class="auth-page">
  <div class="auth-card" role="main" aria-labelledby="fp-title">
    <div class="auth-brand">
      <?php echo getSvgIcon('mail', 32, ''); ?>
      <h1>Réinitialiser le mot de passe</h1>
    </div>
    <h2 class="auth-title" id="fp-title">Entrez votre adresse email</h2>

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
      <div class="input-group input-with-icon">
        <label for="email">Email</label>
        <span class="input-icon"><?php echo getSvgIcon('mail', 16); ?></span>
        <input id="email" type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required autofocus>
      </div>
      <div class="form-actions">
        <button type="submit">Envoyer le lien</button>
        <div class="auth-aux"><a href="connexion.php">Retour à la connexion</a></div>
      </div>
    </form>
  </div>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
