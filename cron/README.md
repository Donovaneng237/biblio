# 📅 Cron - Tâches Programmées Papyrus

## Présentation

Ce dossier contient les scripts à exécuter automatiquement via cron (Linux/Mac) ou Task Scheduler (Windows).

---

## Fichiers

### `send_notifications.php`

**Rôle:** Envoyer les emails de rappel pour les retards

**Fréquence recommandée:** Tous les jours à 9h du matin

**Fonctionnement:**
1. Récupère tous les emprunts en retard (> 14 jours)
2. Regroupe par utilisateur
3. Envoie 1 email par utilisateur avec tous ses retards
4. Log les résultats dans `notifications.log`

---

## Setup Cron

### Linux / Mac

1. **Éditer le crontab:**
```bash
crontab -e
```

2. **Ajouter cette ligne:**
```bash
0 9 * * * /usr/bin/php /var/www/papyrus/cron/send_notifications.php >> /var/www/papyrus/cron/notifications.log 2>&1
```

3. **Signification:**
   - `0 9 * * *` = Tous les jours à 9h00
   - `/usr/bin/php` = Chemin PHP
   - `/var/www/papyrus/cron/send_notifications.php` = Chemin du script
   - `>> ... 2>&1` = Rediriger la sortie vers le log

4. **Vérifier l'installation:**
```bash
crontab -l
```

---

### Windows Task Scheduler

#### Méthode 1: Via GUI

1. **Ouvrir Task Scheduler**
   - Win + R → `taskschd.msc` → Entrée

2. **Créer une tâche basique**
   - Right-click "Task Scheduler Library" → "Create Basic Task..."
   - Nom: "Papyrus - Notifications"
   - Description: "Envoyer les emails de retard Papyrus"

3. **Trigger (Déclencheur)**
   - Sélectionner "Daily"
   - Time: 09:00:00
   - Cliquer "Next"

4. **Action**
   - Sélectionner "Start a program"
   - Program/script: `C:\xampp\php\php.exe`
   - Add arguments: `-f C:\xampp\htdocs\papyrus\cron\send_notifications.php`
   - Start in: `C:\xampp\htdocs\papyrus\cron`
   - Cliquer "Finish"

#### Méthode 2: PowerShell

```powershell
# Créer le trigger
$trigger = New-ScheduledTaskTrigger -Daily -At 9:00AM

# Créer l'action
$action = New-ScheduledTaskAction -Execute "C:\xampp\php\php.exe" -Argument "-f C:\xampp\htdocs\papyrus\cron\send_notifications.php"

# Créer la tâche
Register-ScheduledTask -TaskName "Papyrus_Notifications" `
                       -Trigger $trigger `
                       -Action $action `
                       -Description "Send overdue reminder emails"
```

---

## Logs

### Fichier: `notifications.log`

Chaque exécution log:
```
[2025-11-12 09:00:15] ✅ Succès: 3 email(s) envoyé(s)
[2025-11-12 10:00:20] ✅ Succès: 0 email(s) envoyé(s)
[2025-11-12 11:05:10] ❌ Erreur: SMTP connection failed
```

**Consultation:**
```bash
tail -f cron/notifications.log
```

---

## Configuration Email

Pour que les emails s'envoient correctement:

### 1. Configuration PHP (php.ini)

```ini
[mail function]
SMTP = smtp.mailtrap.io        ; ou votre serveur SMTP
smtp_port = 587                 ; ou 25, 465
```

### 2. Options Recommandées

**Développement (test):**
- Utiliser Mailtrap.io (free)
- Les emails "s'envoient" vers Mailtrap
- Vérifiable depuis le dashboard

**Production:**
- SendGrid (gratuit jusqu'à 100/jour)
- Mailgun (gratuit 5000/mois)
- SMTP dédié (Postfix, Exim)

### 3. Tester Manuellement

```bash
# Via terminal
C:\xampp\php\php.exe -f C:\xampp\htdocs\papyrus\cron\send_notifications.php

# Vous devriez voir:
# [2025-11-12 14:30:45] ✅ Succès: X email(s) envoyé(s)
```

---

## Dépannage

### Les emails ne s'envoient pas

1. **Vérifier PHP configuration:**
```bash
php -i | grep mail
```

2. **Vérifier les permissions:**
   - Dossier `cron/` doit être writable (notifications.log)
   - XAMPP/PHP doit avoir les droits d'accès

3. **Vérifier la connectivité SMTP:**
```bash
telnet smtp.example.com 587
```

4. **Tester avec un script simple:**
```php
<?php
$result = mail('test@example.com', 'Test', 'Message test');
echo $result ? 'OK' : 'Failed';
?>
```

### La tâche ne s'exécute pas

**Windows:**
1. Ouvrir Event Viewer
2. Windows Logs → System
3. Chercher des erreurs liées à Task Scheduler
4. Vérifier les permissions du compte utilisateur

**Linux:**
1. Vérifier que cron est actif: `sudo service cron status`
2. Vérifier les logs: `grep CRON /var/log/syslog`
3. Assurer que le fichier script existe et est lisible

---

## Optimisation

### Limiter la Fréquence d'Envoi

Pour éviter de spammer:

1. **Option 1: Moins fréquent**
   - Changer de quotidien à 2x par semaine
   - `0 9 * * 1,4` (Lundi et jeudi à 9h)

2. **Option 2: Heures creuses**
   - `0 2 * * *` (2h du matin)

3. **Option 3: Avec throttle**
   - Modifier `sendAllOverdueNotifications()` pour ajouter un délai
   - `sleep(2);` entre chaque email

### Monitoring

**Ajouter des alertes (futur):**
- Envoyer un rapport admin si erreur
- Slacker sur le channel tech si fail
- Webhook vers monitoring tool

---

## Points de Contrôle ✅

- ✅ Script syntaxiquement correct
- ✅ Chemins d'accès corrects
- ✅ Permissions fichiers OK
- ✅ Configuration SMTP OK
- ✅ Logs rotatés régulièrement
- ✅ Tâche planifiée et active

---

## Suppression de la Tâche

**Linux/Mac:**
```bash
crontab -e
# Supprimer la ligne, sauvegarder
```

**Windows (GUI):**
1. Task Scheduler
2. Task Scheduler Library
3. Right-click "Papyrus_Notifications"
4. "Delete"

**Windows (PowerShell):**
```powershell
Unregister-ScheduledTask -TaskName "Papyrus_Notifications" -Confirm
```

---

*Documentation pour le système de cron Papyrus* ✨
