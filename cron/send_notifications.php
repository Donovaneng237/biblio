<?php
/**
 * CRON: Envoyer les notifications de retard
 * 
 * À appeler quotidiennement via cron/task scheduler
 * 
 * Linux/Mac crontab:
 *   0 9 * * * /usr/bin/php /var/www/papyrus/cron/send_notifications.php
 * 
 * Windows Task Scheduler:
 *   C:\xampp\php\php.exe -f C:\xampp\htdocs\papyrus\cron\send_notifications.php
 */

require_once __DIR__ . '/../includes/connexion.php';
require_once __DIR__ . '/../includes/fonctions.php';

// Timestamp pour les logs
$timestamp = date('Y-m-d H:i:s');
$logFile = __DIR__ . '/notifications.log';

try {
    // Envoyer les notifications
    $emailsSent = sendAllOverdueNotifications();
    
    $message = "[$timestamp] ✅ Succès: $emailsSent email(s) envoyé(s)\n";
    
} catch (Exception $e) {
    $message = "[$timestamp] ❌ Erreur: " . $e->getMessage() . "\n";
}

// Écrire dans le log
file_put_contents($logFile, $message, FILE_APPEND);

// Echo pour CLI
echo $message;

// Retour code CLI
exit(strpos($message, 'Succès') !== false ? 0 : 1);
?>
