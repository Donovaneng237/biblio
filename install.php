<?php
/**
 * PAPYRUS - Script d'installation et de test
 * Institut Universitaire de la Côte (IUC)
 *
 * Ce script permet d'installer et tester la base de données Papyrus
 * Exécuter une seule fois après configuration XAMPP/WAMP
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

// Configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'papyrus_iuc';

// Chemin vers le fichier SQL
$sql_file = __DIR__ . '/sql/papyrus_database.sql';

// Style CSS pour la page
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Papyrus - IUC</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: #2c3e50;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 2.5em;
            font-weight: 300;
        }
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.8;
        }
        .content {
            padding: 30px;
        }
        .step {
            margin: 20px 0;
            padding: 20px;
            border-left: 4px solid #3498db;
            background: #f8f9fa;
            border-radius: 0 8px 8px 0;
        }
        .step h3 {
            margin: 0 0 10px 0;
            color: #2c3e50;
        }
        .status {
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            font-weight: 500;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 10px 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #2980b9;
        }
        .btn-success {
            background: #27ae60;
        }
        .btn-success:hover {
            background: #229954;
        }
        .btn-danger {
            background: #e74c3c;
        }
        .btn-danger:hover {
            background: #c0392b;
        }
        pre {
            background: #f4f4f4;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            font-size: 14px;
        }
        .progress {
            width: 100%;
            height: 20px;
            background: #ecf0f1;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-bar {
            height: 100%;
            background: #3498db;
            border-radius: 10px;
            transition: width 0.3s;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 PAPYRUS</h1>
            <p>Système de Gestion de Bibliothèque - Institut Universitaire de la Côte</p>
        </div>

        <div class="content">
            <?php

            if (isset($_GET['action'])) {
                switch ($_GET['action']) {
                    case 'install':
                        installDatabase();
                        break;
                    case 'test':
                        testDatabase();
                        break;
                    case 'reset':
                        resetDatabase();
                        break;
                    default:
                        showMainPage();
                        break;
                }
            } else {
                showMainPage();
            }

            function showMainPage() {
                ?>
                <div class="step">
                    <h3>🔧 Prérequis Installation</h3>
                    <ul>
                        <li><strong>XAMPP/WAMP</strong> démarré avec Apache et MySQL</li>
                        <li><strong>PHP 8+</strong> avec extensions PDO et PDO_MySQL</li>
                        <li><strong>MySQL 5.7+</strong> ou MariaDB 10.3+</li>
                    </ul>
                </div>

                <div class="step">
                    <h3>📋 Étapes d'installation</h3>
                    <ol>
                        <li>Vérifier que XAMPP/WAMP est démarré</li>
                        <li>Cliquer sur "Installer la Base de Données"</li>
                        <li>Tester la connexion et les données</li>
                        <li>Accéder à l'application</li>
                    </ol>
                </div>

                <div class="step">
                    <h3>⚡ Actions disponibles</h3>
                    <a href="?action=install" class="btn btn-success">📦 Installer la Base de Données</a>
                    <a href="?action=test" class="btn">🔍 Tester la Connexion</a>
                    <a href="?action=reset" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir réinitialiser la base de données ?')">🔄 Réinitialiser</a>
                </div>

                <div class="info">
                    <strong>ℹ️ Information:</strong>
                    L'installation créera la base de données <code>papyrus_iuc</code> avec des données de test.
                    <br>Comptes de test: admin@iuc.edu.ci / k.assou@etudiant.iuc.edu.ci (mot de passe: password123)
                </div>
                <?php
            }

            function installDatabase() {
                global $db_host, $db_user, $db_pass, $sql_file;

                echo "<h2>🚀 Installation de la Base de Données</h2>";

                // Vérification du fichier SQL
                if (!file_exists($sql_file)) {
                    echo "<div class='error'>❌ Erreur: Fichier SQL non trouvé: $sql_file</div>";
                    return;
                }

                try {
                    // Connexion MySQL sans spécifier de base
                    echo "<div class='step'>";
                    echo "<h3>1. Connexion au serveur MySQL</h3>";
                    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    echo "<div class='success'>✅ Connexion MySQL réussie</div>";
                    echo "</div>";

                    // Lecture et exécution du script SQL
                    echo "<div class='step'>";
                    echo "<h3>2. Exécution du script SQL</h3>";

                    $sql = file_get_contents($sql_file);
                    $statements = array_filter(explode(';', $sql));

                    $total = count($statements);
                    $executed = 0;

                    echo "<div class='progress'><div class='progress-bar' id='progressBar' style='width: 0%'></div></div>";
                    echo "<div id='progressText'>Préparation...</div>";

                    foreach ($statements as $statement) {
                        $statement = trim($statement);
                        if (!empty($statement)) {
                            try {
                                $pdo->exec($statement);
                                $executed++;
                                $percent = ($executed / $total) * 100;
                                echo "<script>
                                    document.getElementById('progressBar').style.width = '$percent%';
                                    document.getElementById('progressText').textContent = 'Exécution: $executed/$total instructions';
                                </script>";
                                flush();
                            } catch (PDOException $e) {
                                if (!strpos($e->getMessage(), 'already exists')) {
                                    echo "<div class='warning'>⚠️ Avertissement: " . htmlspecialchars($e->getMessage()) . "</div>";
                                }
                            }
                        }
                    }

                    echo "<div class='success'>✅ Script SQL exécuté avec succès ($executed instructions)</div>";
                    echo "</div>";

                    // Vérification de l'installation
                    echo "<div class='step'>";
                    echo "<h3>3. Vérification de l'installation</h3>";

                    $pdo = new PDO("mysql:host=$db_host;dbname=papyrus_iuc;charset=utf8mb4", $db_user, $db_pass);

                    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                    echo "<div class='info'>📊 Tables créées: " . implode(', ', $tables) . "</div>";

                    $stats = $pdo->query("
                        SELECT
                            (SELECT COUNT(*) FROM users) as users,
                            (SELECT COUNT(*) FROM categories) as categories,
                            (SELECT COUNT(*) FROM livres) as livres,
                            (SELECT COUNT(*) FROM exemplaires) as exemplaires,
                            (SELECT COUNT(*) FROM emprunts) as emprunts
                    ")->fetch(PDO::FETCH_ASSOC);

                    echo "<div class='success'>";
                    echo "✅ Installation terminée avec succès!<br>";
                    echo "👥 Utilisateurs: {$stats['users']}<br>";
                    echo "📂 Catégories: {$stats['categories']}<br>";
                    echo "📚 Livres: {$stats['livres']}<br>";
                    echo "📖 Exemplaires: {$stats['exemplaires']}<br>";
                    echo "📋 Emprunts: {$stats['emprunts']}";
                    echo "</div>";
                    echo "</div>";

                    echo "<div class='step'>";
                    echo "<h3>4. Prochaines étapes</h3>";
                    echo "<a href='public/index.php' class='btn btn-success'>🌐 Accéder à l'Application</a>";
                    echo "<a href='?action=test' class='btn'>🔍 Tester la Configuration</a>";
                    echo "</div>";

                } catch (PDOException $e) {
                    echo "<div class='error'>❌ Erreur d'installation: " . htmlspecialchars($e->getMessage()) . "</div>";
                    echo "<div class='warning'>💡 Vérifiez que MySQL est démarré dans XAMPP/WAMP</div>";
                }
            }

            function testDatabase() {
                global $db_host, $db_user, $db_pass;

                echo "<h2>🔍 Test de la Configuration</h2>";

                try {
                    // Test de connexion
                    echo "<div class='step'>";
                    echo "<h3>1. Test de connexion MySQL</h3>";
                    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
                    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
                    echo "<div class='success'>✅ Connexion MySQL réussie<br>📊 Version: $version</div>";
                    echo "</div>";

                    // Test de la base Papyrus
                    echo "<div class='step'>";
                    echo "<h3>2. Test de la base Papyrus</h3>";
                    try {
                        $pdo = new PDO("mysql:host=$db_host;dbname=papyrus_iuc;charset=utf8mb4", $db_user, $db_pass);
                        echo "<div class='success'>✅ Base de données 'papyrus_iuc' accessible</div>";

                        // Test des tables
                        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
                        $expected_tables = ['users', 'categories', 'livres', 'exemplaires', 'emprunts', 'logs_activite'];
                        $missing = array_diff($expected_tables, $tables);

                        if (empty($missing)) {
                            echo "<div class='success'>✅ Toutes les tables sont présentes</div>";
                        } else {
                            echo "<div class='warning'>⚠️ Tables manquantes: " . implode(', ', $missing) . "</div>";
                        }

                    } catch (PDOException $e) {
                        echo "<div class='error'>❌ Base 'papyrus_iuc' non accessible: " . htmlspecialchars($e->getMessage()) . "</div>";
                    }
                    echo "</div>";

                    // Test de la classe Database
                    echo "<div class='step'>";
                    echo "<h3>3. Test de la classe Database</h3>";
                    if (file_exists('config/database.php')) {
                        require_once 'config/database.php';
                        try {
                            $db = Database::getInstance();
                            $info = $db->getConnectionInfo();
                            echo "<div class='success'>✅ Classe Database fonctionnelle</div>";
                            echo "<pre>" . json_encode($info, JSON_PRETTY_PRINT) . "</pre>";

                            // Test d'une requête
                            $test = $db->fetch("SELECT COUNT(*) as total FROM users WHERE role = 'admin'");
                            echo "<div class='info'>🔍 Test requête: {$test['total']} administrateur(s) trouvé(s)</div>";

                        } catch (Exception $e) {
                            echo "<div class='error'>❌ Erreur classe Database: " . htmlspecialchars($e->getMessage()) . "</div>";
                        }
                    } else {
                        echo "<div class='warning'>⚠️ Fichier config/database.php non trouvé</div>";
                    }
                    echo "</div>";

                    // Test des comptes utilisateurs
                    echo "<div class='step'>";
                    echo "<h3>4. Comptes de test disponibles</h3>";
                    if (isset($db)) {
                        $users = $db->fetchAll("SELECT uuid, nom, prenom, email, role FROM users ORDER BY role, nom");
                        echo "<table style='width:100%; border-collapse: collapse; margin: 10px 0;'>";
                        echo "<tr style='background: #f8f9fa;'><th style='padding: 8px; border: 1px solid #ddd;'>Matricule</th><th style='padding: 8px; border: 1px solid #ddd;'>Nom</th><th style='padding: 8px; border: 1px solid #ddd;'>Email</th><th style='padding: 8px; border: 1px solid #ddd;'>Rôle</th></tr>";
                        foreach ($users as $user) {
                            echo "<tr>";
                            echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$user['uuid']}</td>";
                            echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$user['nom']} {$user['prenom']}</td>";
                            echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$user['email']}</td>";
                            echo "<td style='padding: 8px; border: 1px solid #ddd;'>";
                            echo $user['role'] === 'admin' ? '🛡️' : ($user['role'] === 'enseignant' ? '👨‍🏫' : '🎓');
                            echo " " . ucfirst($user['role']) . "</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                        echo "<div class='info'>🔑 Mot de passe pour tous les comptes: <strong>password123</strong></div>";
                    }
                    echo "</div>";

                } catch (PDOException $e) {
                    echo "<div class='error'>❌ Erreur de test: " . htmlspecialchars($e->getMessage()) . "</div>";
                }

                echo "<div class='step'>";
                echo "<a href='?' class='btn'>🏠 Retour</a>";
                echo "<a href='public/index.php' class='btn btn-success'>🌐 Accéder à l'Application</a>";
                echo "</div>";
            }

            function resetDatabase() {
                global $db_host, $db_user, $db_pass;

                echo "<h2>🔄 Réinitialisation de la Base de Données</h2>";

                try {
                    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    echo "<div class='step'>";
                    echo "<h3>Suppression de la base existante</h3>";
                    $pdo->exec("DROP DATABASE IF EXISTS papyrus_iuc");
                    echo "<div class='success'>✅ Base de données supprimée</div>";
                    echo "</div>";

                    echo "<div class='info'>La base de données a été réinitialisée. Vous pouvez maintenant la réinstaller.</div>";
                    echo "<a href='?action=install' class='btn btn-success'>📦 Réinstaller</a>";
                    echo "<a href='?' class='btn'>🏠 Retour</a>";

                } catch (PDOException $e) {
                    echo "<div class='error'>❌ Erreur de réinitialisation: " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            }
            ?>

            <div class="step" style="margin-top: 30px; text-align: center; border-left: none; background: #2c3e50; color: white;">
                <h3 style="color: white;">📞 Support Technique</h3>
                <p>En cas de problème, vérifiez que XAMPP/WAMP est correctement démarré<br>
                et que les services Apache et MySQL sont actifs.</p>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh de la barre de progression pendant l'installation
        if (window.location.search.includes('action=install')) {
            setTimeout(() => {
                if (document.getElementById('progressBar')) {
                    document.getElementById('progressText').textContent = 'Installation terminée!';
                }
            }, 2000);
        }
    </script>
</body>
</html>
