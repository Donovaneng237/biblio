<?php
require_once __DIR__ . '/includes/header.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        $errors[] = 'Requête invalide (CSRF).';
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['mot_de_passe'] ?? '';

        if ($nom === '' || $email === '' || $pass === '') {
            $errors[] = 'Tous les champs sont obligatoires.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide.';
        }

        if (empty($errors)) {
            // Vérifier si email existe
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :e');
            $stmt->execute([':e' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Un compte avec cet email existe déjà.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (:n,:e,:p,:r)');
                $ins->execute([':n' => $nom, ':e' => $email, ':p' => $hash, ':r' => 'membre']);
                $_SESSION['flash_success'] = 'Inscription réussie. Vous pouvez vous connecter.';
                redirect('connexion.php');
            }
        }
    }
}
?>

<main class="auth-page">
  <div class="auth-card" role="main" aria-labelledby="reg-title">
    <div class="auth-brand">
      <?php echo getSvgIcon('users', 32, ''); ?>
      <h1>Bibliothèque Papyrus</h1>
    </div>
    <h2 class="auth-title" id="reg-title">Créer un compte</h2>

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
        <label for="nom">Nom</label>
        <span class="input-icon"><?php echo getSvgIcon('user', 16); ?></span>
        <input id="nom" type="text" name="nom" value="<?php echo e($_POST['nom'] ?? ''); ?>" required>
      </div>

      <div class="input-group input-with-icon">
        <label for="email">Email</label>
        <span class="input-icon"><?php echo getSvgIcon('mail', 16); ?></span>
        <input id="email" type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" required>
      </div>

      <div class="input-group input-with-icon" style="position:relative;">
        <label for="mot_de_passe">Mot de passe</label>
        <span class="input-icon"><?php echo getSvgIcon('lock', 16); ?></span>
        <input id="mot_de_passe" type="password" name="mot_de_passe" required>
        <span class="show-password-toggle" id="togglePasswordReg" title="Afficher/masquer le mot de passe"><?php echo getSvgIcon('eye', 18); ?></span>
      </div>

      <div class="form-actions">
        <button type="submit">S'inscrire</button>
        <div class="auth-aux">
          <a href="connexion.php">Déjà un compte ? Connexion</a>
        </div>
      </div>

      <div class="auth-footer">Nous respectons votre vie privée — vos données sont protégées.</div>
    </form>
  </div>
</main>

<script>
// Toggle mot de passe inscription
document.addEventListener('DOMContentLoaded', function(){
  var btn = document.getElementById('togglePasswordReg');
  if (!btn) return;
  var input = document.getElementById('mot_de_passe');
  btn.addEventListener('click', function(e){
    e.preventDefault();
    if (input.type === 'password') {
      input.type = 'text';
      btn.innerHTML = '<?php echo addslashes(getSvgIcon("eye-off",18)); ?>';
    } else {
      input.type = 'password';
      btn.innerHTML = '<?php echo addslashes(getSvgIcon("eye",18)); ?>';
    }
  });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
