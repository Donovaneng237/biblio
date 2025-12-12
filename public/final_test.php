<?php
// Test final pour vérifier que le système est fonctionnel
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Test Final - Papyrus</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .success { color: #27ae60; background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { color: #c0392b; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { color: #2980b9; background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 10px 0; }
        h1 { color: #2c3e50; }
        ul { line-height: 1.8; }
        .btn { display: inline-block; padding: 12px 25px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #2980b9; }
    </style>
</head>
<body>
<div class='container'>
    <h1>✅ Test Final du Système Papyrus</h1>";

// Test 1: Structure des fichiers
echo "<h2>1. Vérification de la Structure</h2>";
$required_files = [
    '../config/database.php',
    '../controllers/AuthController.php',
    '../models/User.php',
    '../utils/Session.php'
];

$all_good = true;
foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ Fichier trouvé: $file</div>";
    } else {
        echo "<div class='error'>❌ Fichier manquant: $file</div>";
        $all_good = false;
    }
}

// Test 2: Connexion à la base de données
echo "<h2>2. Connexion à la Base de Données</h2>";
try {
    require_once '../config/database.php';
    $db = Database::getInstance();
    echo "<div class='success'>✅ Connexion à la base de données réussie</div>";
    
    // Test d'une requête simple
    $result = $db->fetch("SELECT 1 as test");
    if ($result && $result['test'] === 1) {
        echo "<div class='success'>✅ Requête de test réussie</div>";
    } else {
        echo "<div class='error'>❌ Échec de la requête de test</div>";
        $all_good = false;
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Échec de connexion: " . $e->getMessage() . "</div>";
    $all_good = false;
}

// Test 3: Vérification des redirections corrigées
echo "<h2>3. Vérification des Redirections</h2>";
$redirect_files = [
    'public/index.php',
    '../controllers/AuthController.php'
];

$redirect_fixed = true;
foreach ($redirect_files as $file) {
    $full_path = '../' . $file;
    if (file_exists($full_path)) {
        $content = file_get_contents($full_path);
        if (strpos($content, 'Location: /papyrus/public/index.php') !== false) {
            echo "<div class='error'>❌ Redirections non corrigées dans: $file</div>";
            $redirect_fixed = false;
        } else {
            echo "<div class='success'>✅ Redirections corrigées dans: $file</div>";
        }
    }
}

if ($redirect_fixed) {
    echo "<div class='success'>✅ Toutes les redirections ont été corrigées</div>";
} else {
    $all_good = false;
}

// Résultat final
echo "<h2>4. Résultat Final</h2>";
if ($all_good && $redirect_fixed) {
    echo "<div class='success' style='text-align: center; padding: 30px; font-size: 1.2em;'>
            <h3>🎉 SYSTÈME PAPYRUS PRÊT À ÊTRE UTILISÉ !</h3>
            <p>Tous les tests ont été réussis. Le système est maintenant fonctionnel.</p>
            <a href='index.php' class='btn'>Accéder à l'Application</a>
            <a href='../install.php' class='btn' style='background: #27ae60;'>Installer la Base de Données</a>
          </div>";
} else {
    echo "<div class='error' style='text-align: center; padding: 30px;'>
            <h3>⚠️ Quelques problèmes doivent être résolus</h3>
            <p>Vérifiez les erreurs ci-dessus et corrigez-les avant d'utiliser le système.</p>
          </div>";
}

echo "</div></body></html>";
?>