<?php
/**
 * Script de test d'envoi d'email
 * Accès: http://localhost/papyrus/test_email.php
 * IMPORTANTE: À supprimer après tests!
 */

require_once 'includes/connexion.php';
require_once 'includes/fonctions.php';

// Protection
if ($_SERVER['HTTP_HOST'] !== 'localhost' && strpos($_SERVER['HTTP_HOST'], '127.0.0.1') === false) {
    die(' Ce script n\'est disponible qu\'en développement local.');
}

$pdo = getPDO();
$result = '';
$user = null;
$overdue = [];

// Récupérer un utilisateur avec retards
if (empty($result)) {
    $stmt = $pdo->query("
        SELECT DISTINCT u.id, u.nom, u.email
        FROM utilisateurs u
        JOIN emprunts e ON u.id = e.id_utilisateur
        WHERE e.rendu = 0 AND DATEDIFF(CURDATE(), e.date_emprunt) > 14
        LIMIT 1
    ");
    $user = $stmt->fetch();
    
    if ($user) {
        $overdue = getUserOverdueBorrows($user['id']);
    }
}

// Envoyer l'email si demandé et si on a un utilisateur
if ($_GET['action'] ?? null === 'send' && $user) {
    $sent = sendOverdueNotificationEmail($user['email'], $user['nom'], $overdue);
    $result = $sent ? 
        " Email envoyé à: <strong>{$user['email']}</strong>" : 
        " La fonction mail() a retourné false. Vérifier la config PHP.";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Email - Papyrus</title>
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
        .result {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            border-left: 4px solid;
            background: #d4edda;
            border-left-color: #28a745;
            color: #155724;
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
        .box {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .info-row {
            margin: 10px 0;
            display: flex;
            gap: 20px;
        }
        .info-label {
            font-weight: 500;
            min-width: 150px;
            color: #4a5568;
        }
        .badge {
            display: inline-block;
            background: #dc3545;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1> Test d'Envoi d'Email</h1>
        
        <div class="warning">
            <strong>Important:</strong> Ce script est réservé au développement local.
            À supprimer avant de passer en production !
        </div>
        
        <?php if (!empty($result)): ?>
            <div class="result">
                <?php echo $result; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($user && !empty($overdue)): ?>
            <div class="box">
                <h2 style="color: #2c5aa0; margin-bottom: 15px;">Utilisateur avec Retards Trouvé</h2>
                
                <div class="info-row">
                    <div class="info-label">👤 Nom:</div>
                    <div><strong><?php echo e($user['nom']); ?></strong></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label"> Email:</div>
                    <div><strong><?php echo e($user['email']); ?></strong></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label"> Retards:</div>
                    <div>
                        <span class="badge"><?php echo count($overdue); ?></span>
                    </div>
                </div>
                
                <hr style="margin: 20px 0; border: none; border-top: 1px solid #e2e8f0;">
                
                <h3 style="color: #2c5aa0; margin-bottom: 15px;">📋 Détails des Retards</h3>
                
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f5f7fa; border-bottom: 2px solid #e2e8f0;">
                            <th style="padding: 10px; text-align: left;"> Livre</th>
                            <th style="padding: 10px; text-align: left;"> Date</th>
                            <th style="padding: 10px; text-align: left;"> Retard</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdue as $row): ?>
                            <?php $days = getDaysOverdue($row['date_emprunt']); ?>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 10px;">
                                    <strong><?php echo e($row['livre_titre']); ?></strong>
                                    <br>
                                    <small style="color: #888;">par <?php echo e($row['auteur']); ?></small>
                                </td>
                                <td style="padding: 10px;">
                                    <?php echo date('d/m/Y', strtotime($row['date_emprunt'])); ?>
                                </td>
                                <td style="padding: 10px;">
                                    <strong style="color: #dc3545;"><?php echo $days; ?> jour(s)</strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <hr style="margin: 20px 0; border: none; border-top: 1px solid #e2e8f0;">
                
                <h3 style="color: #2c5aa0; margin-bottom: 15px;"> Action de Test</h3>
                <p>
                    <a href="?action=send" class="btn-test" onclick="return confirm('Envoyer un email de test à ' + '<?php echo e($user['email']); ?>' + ' ?')">
                         Envoyer l'email de test
                    </a>
                </p>
                
                <div style="background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 6px; padding: 12px; margin-top: 15px;">
                    <strong style="color: #004085;">Note:</strong> 
                    <p style="margin: 5px 0 0 0; color: #004085; font-size: 0.95em;">
                        En développement local (XAMPP), les emails ne s'envoient généralement pas.
                        Vérifiez la configuration SMTP dans <code>php.ini</code> pour voir l'email dans les logs d'erreur.
                    </p>
                </div>
            </div>
            
        <?php elseif ($user && empty($overdue)): ?>
            <div class="box" style="background: #fff3cd; border-left: 4px solid #ffc107;">
                <h2 style="color: #856404;"> Utilisateur sans Retard</h2>
                <p>Un utilisateur a été trouvé mais il n'a pas de livres en retard.</p>
                <p>
                    <a href="test_retards.php?action=create_overdue" class="btn-test">
                        Créer un emprunt de test en retard
                    </a>
                </p>
            </div>
        <?php else: ?>
            <div class="box" style="background: #f8d7da; border-left: 4px solid #dc3545;">
                <h2 style="color: #721c24;"> Pas de Données de Test</h2>
                <p style="color: #721c24;">
                    Aucun utilisateur avec des livres en retard n'a été trouvé.
                </p>
                <p>
                    <strong>Étapes pour créer des données de test :</strong>
                </p>
                <ol style="color: #721c24;">
                    <li>Allez sur <a href="test_retards.php">test_retards.php</a></li>
                    <li>Cliquez sur " Créer un emprunt en retard (30 jours)"</li>
                    <li>Revenez ici et actualisez la page</li>
                </ol>
            </div>
        <?php endif; ?>
        
        <hr style="margin: 40px 0; border: none; border-top: 1px solid #e2e8f0;">
        
        <h2 style="color: #2c5aa0; margin-bottom: 15px;">📚 Pages Associées</h2>
        <ul style="margin-left: 20px;">
            <li><a href="notifications.php">notifications.php</a> - Page utilisateur des notifications</li>
            <li><a href="admin/notifications.php">admin/notifications.php</a> - Admin: gérer les notifications</li>
            <li><a href="test_retards.php">test_retards.php</a> - Créer des emprunts de test en retard</li>
            <li><a href="index.php">← Retour à l'accueil</a></li>
        </ul>
    </div>
</body>
</html>
