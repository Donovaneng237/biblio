<?php
require_once __DIR__ . '/includes/header.php';

$errors = [];
// Vérifier CSRF à la reception
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        $errors[] = 'Requête invalide (CSRF).';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['mot_de_passe'] ?? '';

        if ($email === '' || $pass === '') {
            $errors[] = 'Email et mot de passe requis.';
        } else {
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT id, nom, mot_de_passe, role FROM utilisateurs WHERE email = :e');
            $stmt->execute([':e' => $email]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($pass, $u['mot_de_passe'])) {
                $errors[] = 'Email ou mot de passe incorrect.';
            } else {
                // Connexion réussie
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['user_name'] = $u['nom'];
                $_SESSION['user_role'] = $u['role'];
                $_SESSION['flash_success'] = 'Connecté en tant que ' . $u['nom'];
                redirect('index.php');
            }
        }
    }
}
?>

<main class="auth-page">
  <div class="auth-card" role="main" aria-labelledby="auth-title">
    <div class="auth-brand">
      <?php echo getSvgIcon('book', 32, ''); ?>
      <h1>Bibliothèque Papyrus</h1>
    </div>
    <h2 class="auth-title" id="auth-title">Se connecter</h2>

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

      <div class="input-group input-with-icon" style="position:relative;">
        <label for="mot_de_passe">Mot de passe</label>
        <span class="input-icon"><?php echo getSvgIcon('lock', 16); ?></span>
        <input id="mot_de_passe" type="password" name="mot_de_passe" required>
        <span class="show-password-toggle" id="togglePassword" title="Afficher/masquer le mot de passe"><?php echo getSvgIcon('eye', 18); ?></span>
      </div>

      <div class="form-actions">
        <button type="submit">Se connecter</button>
        <div class="auth-aux">
          <a href="inscription.php">Créer un compte</a>
        </div>
      </div>

      <div class="auth-footer">En vous connectant, vous acceptez les règles d'utilisation de la bibliothèque.</div>
    </form>
  </div>
</main>

<script>
// Toggle mot de passe
document.addEventListener('DOMContentLoaded', function(){
  var btn = document.getElementById('togglePassword');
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
