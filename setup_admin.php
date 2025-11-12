<?php
/**
 * Utilitaire de configuration : créer un compte administrateur pour la bibliothèque.
 * Usage : Exécutez ce script via PHP-CLI ou accédez via le navigateur.
 * 
 * Ligne de commande (PowerShell XAMPP) :
 *   C:\xampp\php\php.exe setup_admin.php
 * 
 * Ou visitez : http://localhost/papyrus/setup_admin.php
 */

require_once __DIR__ . '/includes/connexion.php';
require_once __DIR__ . '/includes/fonctions.php';

$message = '';
$error = '';

// Vérifier si déjà des admins en base
$pdo = null;
$adminExists = false;
try {
    $pdo = getPDO();
    $stmt = $pdo->query('SELECT COUNT(*) FROM utilisateurs WHERE role = "admin"');
    $count = (int)$stmt->fetchColumn();
    $adminExists = $count > 0;
} catch (Exception $e) {
    $error = 'Erreur connexion BD : ' . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['mot_de_passe'] ?? '';
    $pass_confirm = $_POST['mot_de_passe_confirm'] ?? '';

    if ($nom === '' || $email === '' || $pass === '') {
        $error = 'Tous les champs sont obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide.';
    } elseif ($pass !== $pass_confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($pass) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } else {
        // Vérifier que email n'existe pas
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :e');
        $stmt->execute([':e' => $email]);
        if ($stmt->fetch()) {
            $error = 'Un compte avec cet email existe déjà.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (:n, :e, :p, :r)');
            $ins->execute([':n' => $nom, ':e' => $email, ':p' => $hash, ':r' => 'admin']);
            $message = 'Compte administrateur créé avec succès ! ✓';
            $adminExists = true;
        }
    }
}

?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Configuration Admin — Bibliothèque</title>
  <style>
    * { box-sizing: border-box; }
    body { 
      font-family: Arial, sans-serif; 
      background: #0b1220; 
      color: #cfd8e3;
      margin: 0;
      padding: 20px;
    }
    .container { 
      max-width: 600px; 
      margin: 40px auto; 
      background: #0f1724;
      border: 1px solid #d4af37;
      border-radius: 8px;
      padding: 24px;
    }
    h1 { color: #d4af37; margin-top: 0; }
    .message {
      background: #2d5016;
      color: #8ef;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 16px;
      border-left: 4px solid #8ef;
    }
    .error {
      background: #5d1616;
      color: #faa;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 16px;
      border-left: 4px solid #faa;
    }
    .info {
      background: #1a2a3a;
      color: #9aa7bf;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 16px;
      font-size: 0.9em;
    }
    form {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    label {
      display: flex;
      flex-direction: column;
      gap: 6px;
      font-weight: bold;
    }
    input {
      padding: 8px;
      border: 1px solid #d4af37;
      border-radius: 4px;
      background: #0b1220;
      color: #cfd8e3;
      font-size: 1em;
    }
    button {
      padding: 10px 16px;
      background: #d4af37;
      color: #0b1220;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-weight: bold;
      font-size: 1em;
    }
    button:hover {
      background: #e6c547;
    }
    .success-msg {
      background: #1a3a1a;
      border: 1px solid #8ef;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 16px;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>🔐 Configuration Admin</h1>
    
    <?php if ($message): ?>
      <div class="message success-msg"><?php echo e($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if (!$adminExists): ?>
      <div class="info">
        Aucun administrateur détecté. Créez le compte admin principal ci-dessous.
      </div>

      <?php if ($pdo): ?>
        <form method="post">
          <label>
            Nom complet
            <input type="text" name="nom" required>
          </label>
          <label>
            Email
            <input type="email" name="email" required>
          </label>
          <label>
            Mot de passe (min. 8 caractères)
            <input type="password" name="mot_de_passe" required>
          </label>
          <label>
            Confirmer mot de passe
            <input type="password" name="mot_de_passe_confirm" required>
          </label>
          <button type="submit">Créer le compte admin</button>
        </form>
      <?php else: ?>
        <div class="error">Impossible de se connecter à la base de données. Vérifiez les paramètres dans `includes/connexion.php`.</div>
      <?php endif; ?>

    <?php else: ?>
      <div class="success-msg">
        ✓ Un compte administrateur existe déjà dans la base de données.
        <br><br>
        <a href="connexion.php" style="color: #8ef; text-decoration: underline;">Se connecter</a>
      </div>
    <?php endif; ?>

    <hr style="border: none; border-top: 1px solid #444; margin: 24px 0;">

    <h3>ℹ️ Instructions de configuration (alternative CLI)</h3>
    <div class="info">
      <strong>Méthode 1 : Formulaire ci-dessus</strong><br>
      Remplissez simplement le formulaire pour créer un admin.
      <br><br>
      <strong>Méthode 2 : Ligne de commande (PowerShell)</strong><br>
      Générer un hash de mot de passe :
      <pre style="background: #0b1220; padding: 8px; border-radius: 4px; overflow-x: auto;">C:\xampp\php\php.exe -r "echo password_hash('VotreMotDePasse123', PASSWORD_DEFAULT).PHP_EOL;"</pre>
      Puis insérer l'admin en base (remplacez le hash) :
      <pre style="background: #0b1220; padding: 8px; border-radius: 4px; overflow-x: auto;">mysql -u root -e "INSERT INTO papyrus.utilisateurs (nom,email,mot_de_passe,role) VALUES ('Admin','admin@example.com','$2y$...',  'admin');"</pre>
    </div>

  </div>
</body>
</html>
