<?php
require_once 'includes/header.php';

// Vérifier que l'utilisateur est connecté
if (empty($_SESSION['user_id'])) {
    redirect('connexion.php');
}

// Récupérer les emprunts en retard
$overdueBorrows = getUserOverdueBorrows($_SESSION['user_id']);

// Récupérer aussi l'utilisateur pour les infos
$user = getUserById($_SESSION['user_id']);
?>

<div class="container">
    <h1>📬 Mes Notifications</h1>
    
    <?php if (empty($overdueBorrows)): ?>
        <div class="alert alert-success" style="margin-top: 20px;">
            ✅ Parfait ! Vous n'avez aucun livre en retard.
        </div>
        <a href="profil.php" class="btn">← Retour au profil</a>
    <?php else: ?>
        <div class="alert alert-warning" style="margin-top: 20px;">
            ⚠️ Vous avez <strong><?php echo count($overdueBorrows); ?> livre(s)</strong> en retard. 
            Veuillez les retourner dès que possible.
        </div>
        
        <div style="margin: 30px 0;">
            <h2 style="color: var(--blue); margin-bottom: 20px;">Livres en retard</h2>
            
            <table class="table" style="width: 100%; margin-bottom: 30px;">
                <thead>
                    <tr style="background: var(--blue); color: white;">
                        <th>📖 Livre</th>
                        <th>✍️ Auteur</th>
                        <th>📅 Emprunté le</th>
                        <th>⏰ Retard</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overdueBorrows as $borrow): ?>
                        <?php $days = getDaysOverdue($borrow['date_emprunt']); ?>
                        <tr style="border-bottom: 1px solid var(--border); background: rgba(220, 53, 69, 0.05);">
                            <td style="padding: 12px; font-weight: 500;">
                                <?php echo e($borrow['livre_titre']); ?>
                            </td>
                            <td style="padding: 12px;">
                                <?php echo e($borrow['auteur']); ?>
                            </td>
                            <td style="padding: 12px;">
                                <?php echo format_date($borrow['date_emprunt']); ?>
                            </td>
                            <td style="padding: 12px;">
                                <span class="badge-danger" style="background: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; font-weight: bold;">
                                    ⏰ <?php echo $days; ?> jour(s)
                                </span>
                            </td>
                            <td style="padding: 12px;">
                                <form method="POST" action="emprunt.php" style="display: inline;">
                                    <input type="hidden" name="emprunt_id" value="<?php echo $borrow['id']; ?>">
                                    <input type="hidden" name="action" value="retourner">
                                    <button type="submit" class="btn btn-success" style="background: #28a745; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.9em;">
                                        ✅ Retourner
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="background: var(--card); padding: 20px; border-radius: 8px; border-left: 4px solid var(--accent); margin-bottom: 20px;">
                <h3 style="color: var(--blue); margin-bottom: 10px;">📋 Informations importantes</h3>
                <ul style="margin-left: 20px;">
                    <li>La période d'emprunt standard est de <strong>14 jours</strong>.</li>
                    <li>Après ce délai, vous recevrez des notifications par email.</li>
                    <li>Vous pouvez retourner vos livres directement via cette plateforme.</li>
                    <li>Pour toute question, contactez-nous !</li>
                </ul>
            </div>
            
            <a href="profil.php" class="btn">← Retour au profil</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
