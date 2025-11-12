<?php
require_once '../includes/header.php';
require_once '../includes/admin_sidebar.php';

// Vérifier que c'est un admin
requireAdmin();

// Traiter l'envoi d'emails si demandé
if ($_POST['action'] ?? null === 'send_emails') {
    $emailsSent = sendAllOverdueNotifications();
    $_SESSION['flash_success'] = "✅ $emailsSent email(s) de notification envoyé(s) avec succès !";
}

// Récupérer tous les retards
$allOverdue = getAllOverdueBorrows();
?>

<div class="admin-content">
    <h1>📬 Gestion des Notifications</h1>
    
    <?php if (!empty($allOverdue)): ?>
        <div class="alert" style="background: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107; padding: 16px; margin-bottom: 20px; border-radius: 4px;">
            <strong>⚠️ Attention :</strong> Il y a <strong><?php echo count($allOverdue); ?> emprunt(s) en retard</strong> dans le système.
        </div>
        
        <div style="background: var(--card); padding: 20px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid var(--accent);">
            <h3 style="color: var(--blue); margin-bottom: 15px;">📧 Actions disponibles</h3>
            <p style="margin-bottom: 15px;">Vous pouvez envoyer des emails de rappel aux utilisateurs ayant des livres en retard :</p>
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="send_emails">
                <button type="submit" class="btn" style="background: var(--blue); color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500;">
                    📧 Envoyer les emails de rappel
                </button>
            </form>
        </div>
        
        <h2 style="color: var(--blue); margin-bottom: 20px;">📋 Détail des retards</h2>
        
        <table class="table" style="width: 100%; background: var(--card); border-collapse: collapse;">
            <thead>
                <tr style="background: var(--blue); color: white;">
                    <th style="padding: 12px; text-align: left;">📖 Livre</th>
                    <th style="padding: 12px; text-align: left;">✍️ Auteur</th>
                    <th style="padding: 12px; text-align: left;">👤 Utilisateur</th>
                    <th style="padding: 12px; text-align: left;">📧 Email</th>
                    <th style="padding: 12px; text-align: left;">📅 Emprunté le</th>
                    <th style="padding: 12px; text-align: left;">⏰ Retard</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allOverdue as $borrow): ?>
                    <?php $days = getDaysOverdue($borrow['date_emprunt']); ?>
                    <tr style="border-bottom: 1px solid var(--border); background: <?php echo $days > 21 ? 'rgba(220, 53, 69, 0.1)' : 'rgba(255, 193, 7, 0.05)'; ?>;">
                        <td style="padding: 12px;">
                            <strong><?php echo e($borrow['livre_titre']); ?></strong>
                        </td>
                        <td style="padding: 12px;">
                            <?php echo e($borrow['auteur']); ?>
                        </td>
                        <td style="padding: 12px;">
                            <?php echo e($borrow['user_name']); ?>
                        </td>
                        <td style="padding: 12px;">
                            <a href="mailto:<?php echo e($borrow['email']); ?>" style="color: var(--blue); text-decoration: none;">
                                <?php echo e($borrow['email']); ?>
                            </a>
                        </td>
                        <td style="padding: 12px;">
                            <?php echo format_date($borrow['date_emprunt']); ?>
                        </td>
                        <td style="padding: 12px;">
                            <span style="background: <?php echo $days > 21 ? '#dc3545' : '#ffc107'; ?>; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold;">
                                <?php echo $days; ?> j
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
    <?php else: ?>
        <div class="alert alert-success" style="margin-top: 20px;">
            ✅ Excellent ! Aucun emprunt en retard dans le système.
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/admin_footer.php'; ?>
