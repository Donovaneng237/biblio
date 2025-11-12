<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/fonctions.php';

requireAdmin('../connexion.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $annee = isset($_POST['annee_publication']) ? (int)$_POST['annee_publication'] : null;

    if ($titre === '' || $auteur === '') {
        $errors[] = 'Titre et auteur sont requis.';
    }

    $imageName = null;
    if (!empty($_FILES['image']['name'])) {
        $up = $_FILES['image'];
        if ($up['error'] === UPLOAD_ERR_OK) {
            $safe = sanitize_filename($up['name']);
            $target = __DIR__ . '/../assets/images/' . $safe;
              if (move_uploaded_file($up['tmp_name'], $target)) {
                  $imageName = $safe;
              } else {
                  $errors[] = 'Erreur lors de l\'upload de l\'image.';
              }
          } else {
              $errors[] = 'Erreur fichier upload.';
          }
      }

      if (empty($errors)) {
          $id = createBook([
              'titre' => $titre,
              'auteur' => $auteur,
              'categorie' => $categorie,
              'annee_publication' => $annee,
              'disponible' => 1,
              'image' => $imageName,
          ]);
          $_SESSION['flash_success'] = 'Livre créé (ID ' . $id . ').';
          redirect('gestion_livres.php');
      }
  }
  ?>

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <h1>Ajouter un livre</h1>

  <?php if (!empty($errors)): ?>
    <ul class="errors">
      <?php foreach ($errors as $err): ?>
        <li><?php echo e($err); ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" style="max-width: 500px;">
    <div><label>Titre<br><input type="text" name="titre" value="<?php echo e($_POST['titre'] ?? ''); ?>" required></label></div>
    <div><label>Auteur<br><input type="text" name="auteur" value="<?php echo e($_POST['auteur'] ?? ''); ?>" required></label></div>
    <div><label>Catégorie<br><input type="text" name="categorie" value="<?php echo e($_POST['categorie'] ?? ''); ?>"></label></div>
    <div><label>Année publication<br><input type="number" name="annee_publication" value="<?php echo e($_POST['annee_publication'] ?? ''); ?>"></label></div>
    <div><label>Image<br><input type="file" name="image" accept="image/*"></label></div>
    <div><button type="submit">Ajouter le livre</button></div>
  </form>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>