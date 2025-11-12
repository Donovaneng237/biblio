<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/fonctions.php';
requireAdmin('../connexion.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['flash_error'] = 'ID de livre invalide.';
    redirect('gestion_livres.php');
}

$book = getBookById($id);
if (!$book) {
    $_SESSION['flash_error'] = 'Livre introuvable.';
    redirect('gestion_livres.php');
}
?>

<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <h1>✏️ Modifier un livre</h1>

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $annee = isset($_POST['annee_publication']) ? (int)$_POST['annee_publication'] : null;
    $dispo = isset($_POST['disponible']) ? 1 : 0;

    if ($titre === '' || $auteur === '') {
        $errors[] = 'Titre et auteur requis.';
    }

    $imageName = $book['image'];
    if (!empty($_FILES['image']['name'])) {
        $up = $_FILES['image'];
        if ($up['error'] === UPLOAD_ERR_OK) {
            $safe = sanitize_filename($up['name']);
            $target = __DIR__ . '/../assets/images/' . $safe;
            if (move_uploaded_file($up['tmp_name'], $target)) {
                // supprimer ancienne image
                if (!empty($book['image'])) {
                    $old = __DIR__ . '/../assets/images/' . $book['image'];
                    if (file_exists($old)) @unlink($old);
                }
                $imageName = $safe;
            } else {
                $errors[] = 'Erreur upload image.';
            }
        } else {
            $errors[] = 'Erreur fichier upload.';
        }
    }

    if (empty($errors)) {
        updateBook($id, [
            'titre' => $titre,
            'auteur' => $auteur,
            'categorie' => $categorie,
            'annee_publication' => $annee,
            'disponible' => $dispo,
            'image' => $imageName,
        ]);
        $_SESSION['flash_success'] = 'Livre mis à jour.';
        redirect('gestion_livres.php');
    }
}

?>

<main class="container">
  <h2>Éditer le livre</h2>
  <?php if (!empty($errors)): ?>
    <ul class="errors">
      <?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <div><label>Titre<br><input type="text" name="titre" value="<?php echo e($_POST['titre'] ?? $book['titre']); ?>"></label></div>
    <div><label>Auteur<br><input type="text" name="auteur" value="<?php echo e($_POST['auteur'] ?? $book['auteur']); ?>"></label></div>
    <div><label>Catégorie<br><input type="text" name="categorie" value="<?php echo e($_POST['categorie'] ?? $book['categorie']); ?>"></label></div>
    <div><label>Année publication<br><input type="number" name="annee_publication" value="<?php echo e($_POST['annee_publication'] ?? $book['annee_publication']); ?>"></label></div>
    <div><label>Disponible <input type="checkbox" name="disponible" <?php echo (isset($_POST['disponible']) ? 'checked' : ($book['disponible'] ? 'checked' : '')); ?>></label></div>
    <div>
      <?php if (!empty($book['image'])): ?>
        <img src="../assets/images/<?php echo e($book['image']); ?>" style="max-height:80px"><br>
      <?php endif; ?>
      <label>Changer l'image<br><input type="file" name="image" accept="image/*"></label>
    </div>
    <div><button type="submit">Enregistrer</button></div>
  </form>

<?php
require_once __DIR__ . '/../includes/admin_footer.php';
?>
