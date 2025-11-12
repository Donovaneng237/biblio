<?php
/**
 * Script de test pour créer des emprunts en retard
 * Accès: http://localhost/papyrus/test_retards.php
 * IMPORTANTE: À supprimer après tests!
 */

require_once 'includes/connexion.php';
require_once 'includes/fonctions.php';

// Protection: vérifier que nous sommes en développement
if ($_SERVER['HTTP_HOST'] !== 'localhost' && strpos($_SERVER['HTTP_HOST'], '127.0.0.1') === false) {
    die('❌ Ce script n\'est disponible qu\'en développement local.');
}

$pdo = getPDO();
$message = '';

// Créer un emprunt en retard si demandé
if ($_GET['action'] ?? null === 'create_overdue') {
    try {
        // Récupérer un livre et un utilisateur
        $book = $pdo->query("SELECT id FROM livres LIMIT 1")->fetch();
        $user = $pdo->query("SELECT id FROM utilisateurs WHERE role = 'membre' LIMIT 1")->fetch();
        
        if (!$book || !$user) {
            throw new Exception('❌ Nécessaire: au moins 1 livre et 1 utilisateur');
        }
        
        // Insérer un emprunt datant de 30 jours
        $stmt = $pdo->prepare("INSERT INTO emprunts 
            (id_livre, id_utilisateur, date_emprunt, rendu) 
            VALUES (?, ?, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 0)");
        
        $stmt->execute([$book['id'], $user['id']]);
        
        $message = "✅ Emprunt de test créé (30 jours de retard) - Livre ID: {$book['id']}, Utilisateur ID: {$user['id']}";
    } catch (Exception $e) {
        $message = "❌ Erreur: " . $e->getMessage();
    }
}

// Afficher les retards actuels
$overdue = $pdo->query("
    SELECT e.*, l.titre, u.nom, u.email, DATEDIFF(CURDATE(), e.date_emprunt) as jours_retard
    FROM emprunts e
    JOIN livres l ON e.id_livre = l.id
    JOIN utilisateurs u ON e.id_utilisateur = u.id
    WHERE e.rendu = 0 AND DATEDIFF(CURDATE(), e.date_emprunt) > 14
    ORDER BY e.date_emprunt ASC
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Retards - Papyrus</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .test-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            color: #856404;
        }
        .message {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 6px;
            border-left: 4px solid;
        }
        .message.success {
            background: #d4edda;
            border-left-color: #28a745;
            color: #155724;
        }
        .message.error {
            background: #f8d7da;
            border-left-color: #dc3545;
            color: #721c24;
        }
        .btn-test {
            background: #2c5aa0;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        .btn-test:hover {
            background: #1e3a5f;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .table th {
            background: #2c5aa0;
            color: white;
            font-weight: bold;
        }
        .table tr:hover {
            background: #f5f7fa;
        }
        .badge-danger {
            background: #dc3545;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>🧪 Test du Système de Notifications</h1>
        
        <div class="warning">
            ⚠️ <strong>Important:</strong> Ce script est réservé au développement local.
            À supprimer avant de passer en production !
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo strpos($message, '✅') !== false ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <h2>📋 Actions de Test</h2>
        
        <p>
            <a href="?action=create_overdue" class="btn-test">
                ✅ Créer un emprunt en retard (30 jours)
            </a>
        </p>
        
        <h2>📊 Emprunts en Retard Actuels</h2>
        
        <?php if (empty($overdue)): ?>
            <p style="color: #28a745; font-weight: 500;">
                ✅ Aucun emprunt en retard actuellement.
            </p>
        <?php else: ?>
            <p style="color: #dc3545; font-weight: 500; margin-bottom: 15px;">
                ⚠️ <?php echo count($overdue); ?> emprunt(s) en retard
            </p>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>📖 Livre</th>
                        <th>👤 Utilisateur</th>
                        <th>📧 Email</th>
                        <th>📅 Emprunté le</th>
                        <th>⏰ Jours Retard</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overdue as $row): ?>
                        <tr>
                            <td><strong><?php echo e($row['titre']); ?></strong></td>
                            <td><?php echo e($row['nom']); ?></td>
                            <td><a href="mailto:<?php echo e($row['email']); ?>"><?php echo e($row['email']); ?></a></td>
                            <td><?php echo date('d/m/Y', strtotime($row['date_emprunt'])); ?></td>
                            <td>
                                <span class="badge-danger">
                                    <?php echo $row['jours_retard']; ?> jours
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <h3 style="color: #2c5aa0; margin-top: 30px;">🧪 Tests Recommandés</h3>
            <ol>
                <li>Connectez-vous avec un utilisateur qui a des emprunts en retard</li>
                <li>Allez sur <a href="notifications.php" target="_blank">notifications.php</a></li>
                <li>Vérifiez que le badge apparaît dans le header</li>
                <li>Allez à <a href="admin/notifications.php" target="_blank">admin/notifications.php</a></li>
                <li>Cliquez sur "📧 Envoyer les emails de rappel"</li>
                <li>Vérifiez les logs PHP si les emails ne s'envoient pas</li>
            </ol>
            
            <h3 style="color: #2c5aa0; margin-top: 30px;">📧 Test d'Email Direct</h3>
            <p>
                Accédez à <a href="test_email.php" target="_blank">test_email.php</a> 
                pour tester l'envoi d'un email à un utilisateur avec retard.
            </p>
        <?php endif; ?>
        
        <hr style="margin: 40px 0; border: none; border-top: 1px solid #e2e8f0;">
        
        <p style="text-align: center; color: #888; font-size: 0.9em;">
            <a href="index.php">← Retour à l'accueil</a>
        </p>
    </div>
</body>
</html>
