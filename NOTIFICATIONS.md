# 📬 Système de Notifications - Documentation

## Vue d'ensemble

Le système de notifications de Papyrus permet de:
- **Afficher un badge** avec le nombre de livres en retard dans la navigation utilisateur
- **Page de notifications** pour consulter les détails des retards
- **Emails de rappel** automatiques pour les utilisateurs ayant des livres en retard

---

## Fonctionnalités

### 1. Badge de Notification (Header)

Quand un utilisateur connecté a des livres en retard :
- Un badge rouge avec le compte s'affiche à côté de "📬 Notifications" dans le header
- Le badge pulse/clignote pour attirer l'attention
- Clic pour accéder à la page de notifications

**Fichiers impliqués:**
- `includes/header.php` - Affichage du badge
- `assets/css/style.css` - Styles (.badge, .nav-notifications, @keyframes pulse)

### 2. Page de Notifications (User)

URL: `/notifications.php`

**Fonctionnalités:**
- Liste tous les emprunts en retard de l'utilisateur
- Affiche le nombre de jours de retard
- Bouton "Retourner" pour chaque livre
- Bloc d'informations sur les conditions

**Détails affichés:**
- 📖 Titre du livre
- ✍️ Auteur
- 📅 Date d'emprunt
- ⏰ Nombre de jours de retard
- Bouton d'action "Retourner"

### 3. Page Admin de Gestion des Notifications

URL: `/admin/notifications.php`

**Fonctionnalités:**
- Vue d'ensemble de tous les retards du système
- Tableau avec: Livre, Auteur, Utilisateur, Email, Date, Retard
- Bouton pour envoyer les emails de rappel en masse
- Indicateurs visuels (rouge si > 21 jours, orange si > 14 jours)

**Actions disponibles:**
- 📧 Envoyer les emails de rappel (tous les utilisateurs avec retards)

---

## Fonctions PHP

### Côté Utilisateur

#### `getUserOverdueBorrows($userId)`
```php
/**
 * Récupère les emprunts en retard pour un utilisateur
 * @param int $userId
 * @return array Les emprunts avec détails du livre
 */
```

**Retour:** Array avec clés:
- `id` - ID de l'emprunt
- `id_livre`, `id_utilisateur`
- `date_emprunt`, `date_retour`
- `livre_titre`, `auteur`

**Condition:** Retard > 14 jours (la période d'emprunt standard)

#### `countUserOverdueBorrows($userId)`
```php
/**
 * Compte les emprunts en retard pour un utilisateur
 * @param int $userId
 * @return int Nombre d'emprunts en retard
 */
```

---

### Côté Admin

#### `getAllOverdueBorrows()`
```php
/**
 * Récupère tous les emprunts en retard du système
 * @return array Les emprunts avec infos utilisateur
 */
```

**Retour:** Array avec clés additionnelles:
- `user_name` - Nom de l'utilisateur
- `email` - Email de l'utilisateur

#### `sendOverdueNotificationEmail($email, $userName, $overdueBorrows)`
```php
/**
 * Envoie un email de notification de retard
 * @param string $email
 * @param string $userName
 * @param array $overdueBorrows
 * @return bool Succès/Échec
 */
```

**Contenu du mail:**
- Greeting personnalisé
- Nombre total de livres en retard
- Liste des livres avec date et nombre de jours de retard
- CTA pour retourner les livres

#### `sendAllOverdueNotifications()`
```php
/**
 * Envoie des emails de notification pour tous les retards
 * Fonction à appeler via cron ou page admin
 * @return int Nombre d'emails envoyés
 */
```

**Logique:**
1. Récupère tous les emprunts en retard
2. Les groupe par utilisateur
3. Envoie 1 email par utilisateur (avec tous ses retards)
4. Retourne le nombre d'emails envoyés

---

## Configuration Email

### Configuration de Base (mail())

Le système utilise la fonction PHP native `mail()`. Pour le configurer:

**Fichier: `php.ini` (XAMPP)**
```ini
[mail function]
SMTP = localhost
smtp_port = 25
sendmail_from = notifications@papyrus-bibliotheque.local
```

### Configuration Avancée (SMTP)

Pour un environnement de production, considérez:
- **SendGrid** - Service cloud
- **Mailgun** - Service cloud
- **SMTP local** - Postfix/Sendmail sur le serveur

### Test d'Envoi

Créer un fichier `test_email.php`:
```php
<?php
require_once 'includes/connexion.php';
require_once 'includes/fonctions.php';

// Récupérer un utilisateur avec retards
$pdo = getPDO();
$stmt = $pdo->query("SELECT u.*, COUNT(e.id) as retard_count
                     FROM utilisateurs u
                     LEFT JOIN emprunts e ON u.id = e.id_utilisateur 
                     WHERE e.rendu = 0 AND DATEDIFF(CURDATE(), e.date_emprunt) > 14
                     GROUP BY u.id LIMIT 1");
$user = $stmt->fetch();

if ($user) {
    $overdue = getUserOverdueBorrows($user['id']);
    $result = sendOverdueNotificationEmail($user['email'], $user['nom'], $overdue);
    echo $result ? "✅ Email envoyé!" : "❌ Erreur lors de l'envoi";
} else {
    echo "❌ Aucun utilisateur avec retard trouvé";
}
?>
```

Accès via navigateur: `http://localhost/papyrus/test_email.php`

---

## Intégration Cron (Automatisation)

Pour envoyer les emails automatiquement chaque jour:

### Sur Linux/Mac

Ajouter au crontab:
```bash
0 9 * * * /usr/bin/php /var/www/papyrus/cron/send_notifications.php
```

Crée le fichier `cron/send_notifications.php`:
```php
<?php
require_once __DIR__ . '/../includes/connexion.php';
require_once __DIR__ . '/../includes/fonctions.php';

$count = sendAllOverdueNotifications();
echo "[" . date('Y-m-d H:i:s') . "] Envoyé: $count emails\n";

// Log optionnel
file_put_contents(__DIR__ . '/notifications.log', 
    "[" . date('Y-m-d H:i:s') . "] Envoyé: $count emails\n", 
    FILE_APPEND);
?>
```

### Sur Windows (Task Scheduler)

1. Ouvrir Task Scheduler
2. Créer une tâche
3. Trigger: Daily à 9:00 AM
4. Action: `C:\xampp\php\php.exe -f C:\xampp\htdocs\papyrus\cron\send_notifications.php`

---

## Styles CSS

### Badge de Notification

```css
.nav-notifications {
  position: relative;
  display: flex;
  align-items: center;
  gap: 6px;
}

.badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 24px;
  height: 24px;
  padding: 0 6px;
  border-radius: 12px;
  font-size: 0.75em;
  font-weight: bold;
  animation: pulse 2s ease-in-out infinite;
}

.badge-danger {
  background: #dc3545;
  color: #ffffff;
}

@keyframes pulse {
  0%, 100% {
    box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
  }
  50% {
    box-shadow: 0 0 0 8px rgba(220, 53, 69, 0);
  }
}
```

---

## Flux Utilisateur

### Voir Notifications (Utilisateur)

1. Utilisateur connecté voit le badge "📬 Notifications" avec un nombre
2. Clic sur le badge → Page `/notifications.php`
3. Page affiche la liste des livres en retard
4. Utilisateur peut:
   - Consulter les détails
   - Cliquer "Retourner" pour marquer comme retourné
   - Retour au profil

### Envoyer Emails (Admin)

1. Admin connecté va à `/admin/notifications.php`
2. Voit le tableau de tous les retards
3. Clique sur "📧 Envoyer les emails de rappel"
4. Système envoie les emails groupés par utilisateur
5. Flash message: "✅ X email(s) envoyé(s)"

---

## Problématiques Connues

### 1. Emails non reçus

**Cause possible:** Configuration SMTP non correcte

**Solution:**
- Vérifier `php.ini` (section `[mail function]`)
- Sur Windows, installer Sendmail ou utiliser un service
- En local, les emails vont souvent dans les spams

### 2. Emails en masse

**Limite:** Pas de throttling entre les emails

**Solution:** Ajouter un délai entre les envois si volume important
```php
sleep(1); // 1 seconde entre chaque email
```

### 3. Notifs ne disparaissent pas

Les notifications restent jusqu'au retour du livre. C'est volontaire pour rappeler l'utilisateur.

---

## Améliorations Futures

- [ ] Système de préférences d'email (opt-in/out)
- [ ] Fréquence personnalisable (quotidien, hebdo)
- [ ] Rappels multiples (1x par semaine)
- [ ] Notifications SMS
- [ ] In-app notifications persistent (table `notifications`)
- [ ] Marquage des notifs comme lues/ignorées

---

## Testing

### Créer des Retards pour Test

```php
<?php
require_once 'includes/connexion.php';

$pdo = getPDO();

// Créer un emprunt fake en retard de 30 jours
$stmt = $pdo->prepare("INSERT INTO emprunts 
    (id_livre, id_utilisateur, date_emprunt, rendu) 
    VALUES (?, ?, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 0)");

$stmt->execute([1, 1]); // Livre 1, Utilisateur 1

echo "✅ Emprunt de test créé (30 jours de retard)";
?>
```

---

**Fin de la documentation** ✅
