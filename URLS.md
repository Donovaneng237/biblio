# 🔗 URLs Papyrus - Guide d'Accès Rapide

## 📍 URLs Principales

### 🏠 Pages Publiques

| URL | Description | Authentification |
|-----|-------------|------------------|
| http://localhost/papyrus/ | Landing page d'accueil | Non requise |
| http://localhost/papyrus/livres.php | Listing livres avec filtres | Non requise |
| http://localhost/papyrus/details.php?id=1 | Détails d'un livre | Non requise |
| http://localhost/papyrus/connexion.php | Connexion utilisateur | Non requise |
| http://localhost/papyrus/inscription.php | Inscription nouvel compte | Non requise |
| http://localhost/papyrus/logout.php | Déconnexion | Requise |

### 👤 Pages Utilisateur (Authentification Requise)

| URL | Description | Rôle |
|-----|-------------|------|
| http://localhost/papyrus/profil.php | Mon profil + historique | Membre+ |
| http://localhost/papyrus/notifications.php | Mes notifications/retards | Membre+ |

### ⚙️ Pages Admin (Admin Only)

| URL | Description | Rôle |
|-----|-------------|------|
| http://localhost/papyrus/admin/dashboard.php | Tableau de bord admin | Admin |
| http://localhost/papyrus/admin/gestion_livres.php | Liste des livres (CRUD) | Admin |
| http://localhost/papyrus/admin/ajout_livre.php | Ajouter un nouveau livre | Admin |
| http://localhost/papyrus/admin/edit_livre.php?id=1 | Éditer un livre | Admin |
| http://localhost/papyrus/admin/gestion_emprunts.php | Gestion des emprunts | Admin |
| http://localhost/papyrus/admin/gestion_utilisateurs.php | Gestion des utilisateurs | Admin |
| http://localhost/papyrus/admin/notifications.php | Gestion des notifications | Admin |

### 🧪 Pages de Test (Développement Seulement)

| URL | Description | Accès |
|-----|-------------|-------|
| http://localhost/papyrus/icones.php | Galerie des icônes SVG | Public |
| http://localhost/papyrus/test_retards.php | Créer emprunts de test | Local only |
| http://localhost/papyrus/test_email.php | Tester envoi email | Local only |
| http://localhost/papyrus/setup_admin.php | Créer compte administrateur | Public |

### 📚 Documentation (Pages)

| URL | Description | Format |
|-----|-------------|--------|
| http://localhost/papyrus/README.md | Documentation principale | Markdown |
| http://localhost/papyrus/NOTIFICATIONS.md | Système notifications | Markdown |
| http://localhost/papyrus/ICONES.md | Guide des icônes SVG | Markdown |
| http://localhost/papyrus/PROJECT_SUMMARY.md | Vue d'ensemble projet | Markdown |
| http://localhost/papyrus/CHANGELOG.md | Historique des versions | Markdown |
| http://localhost/papyrus/DELIVERY.md | Fiche de livraison | Markdown |

---

## 🔐 Authentification

### Créer Compte Admin

**Option 1: Via Web (Facile)**
```
1. Accédez: http://localhost/papyrus/setup_admin.php
2. Remplissez: Nom, Email, Mot de passe
3. Cliquez "Créer Admin"
```

**Option 2: Via PowerShell**
```powershell
# Générer hash
$hash = & "C:\xampp\php\php.exe" -r "echo password_hash('YourPassword123', PASSWORD_DEFAULT);"

# Insérer en BD
mysql -u root papyrus -e "INSERT INTO utilisateurs (nom,email,mot_de_passe,role) VALUES ('Admin','admin@test.com','$hash','admin');"
```

### Se Connecter

```
1. Accédez: http://localhost/papyrus/connexion.php
2. Email: admin@test.com (votre email admin)
3. Password: YourPassword123 (votre mot de passe)
4. Cliquez "Connexion"
```

### Créer Compte Membre

```
1. Accédez: http://localhost/papyrus/inscription.php
2. Nom: John Doe
3. Email: john@example.com
4. Mot de passe: SecurePass123
5. Cliquez "S'inscrire"
6. Se connecter avec ces identifiants
```

---

## 🔍 Parcours Test Recommandés

### Test Complet (15-20 min)

```
1. Accès → http://localhost/papyrus/
   ✓ Voir landing page
   ✓ Consulter statistiques
   ✓ Explorer catégories

2. Navigation → http://localhost/papyrus/livres.php
   ✓ Lister tous les livres
   ✓ Appliquer filtres (catégorie, auteur)
   ✓ Trier par titre/auteur
   ✓ Tester pagination

3. Détails → http://localhost/papyrus/details.php?id=1
   ✓ Voir détails du livre
   ✓ Vérifier image
   ✓ Cliquer "S'inscrire" pour emprunter

4. Inscription → http://localhost/papyrus/inscription.php
   ✓ Créer compte membre
   ✓ Vérifier message succès
   ✓ Redirection connexion

5. Connexion → http://localhost/papyrus/connexion.php
   ✓ Se connecter
   ✓ Vérifier header change
   ✓ Voir "Mon compte" + "Déconnecter"

6. Emprunt → http://localhost/papyrus/details.php?id=1
   ✓ Revenir sur détails
   ✓ Cliquer "Emprunter ce livre"
   ✓ Vérifier message succès

7. Profil → http://localhost/papyrus/profil.php
   ✓ Voir historique emprunts
   ✓ Voir statistiques
   ✓ Tester édition profil

8. Retour → http://localhost/papyrus/profil.php
   ✓ Cliquer "Retourner"
   ✓ Vérifier mise à jour statut

9. Admin → http://localhost/papyrus/admin/dashboard.php
   ✓ Accédez si compte admin
   ✓ Voir dashboard
   ✓ Consulter statistiques

10. Notifications → http://localhost/papyrus/test_retards.php
    ✓ Créer emprunt en retard
    ✓ Accédez http://localhost/papyrus/notifications.php
    ✓ Voir badge et liste retards
```

---

## 🎨 Tests Design & Features

### Icônes
```
http://localhost/papyrus/icones.php
- Voir galerie interactive
- Vérifier 25+ icônes
- Tester différentes tailles
- Vérifier couleurs
```

### Responsive Design
```
1. Réduire fenêtre navigateur
2. Voir adaptation mobile
3. Tester sur différentes résolutions
4. Vérifier navigation

Points de rupture:
- Desktop: >1024px
- Tablet: 768-1024px
- Mobile: <768px
```

### Animations
```
1. Hover sur boutons
2. Pulse sur badge notifications
3. Slide sur messages flash
4. Transitions sur hovers
```

---

## 🔧 Fonctionnalités à Tester

### Authentification
- [ ] Inscription (validation email unique)
- [ ] Connexion (validation mot de passe)
- [ ] Logout (clear session)
- [ ] Admin creation (setup_admin.php)

### Livres
- [ ] CRUD complet (admin)
- [ ] Upload image (formats + taille)
- [ ] Recherche texte
- [ ] Filtres (catégorie, auteur, année)
- [ ] Tri (titre, auteur, année)

### Emprunts
- [ ] Emprunt (disponibilité vérifiée)
- [ ] Retour (statut mis à jour)
- [ ] Historique visible
- [ ] Calcul retard (> 14j)

### Notifications
- [ ] Badge dans header
- [ ] Page notifications
- [ ] Emails retard
- [ ] Admin panel

### Admin
- [ ] Gestion livres
- [ ] Gestion users
- [ ] Gestion emprunts
- [ ] Gestion notifications
- [ ] Sidebar navigation

---

## 📊 Raccourcis PhpMyAdmin

```
http://localhost/phpmyadmin/

Database: papyrus
Tables:
  - livres (SELECT count: 15)
  - utilisateurs (voir rôles)
  - emprunts (voir historique)
```

---

## 💬 Commandes Utiles

### MySQL

```bash
# Afficher tous les livres
mysql -u root -e "SELECT * FROM papyrus.livres;"

# Afficher tous les utilisateurs
mysql -u root -e "SELECT * FROM papyrus.utilisateurs;"

# Afficher emprunts en retard
mysql -u root -e "SELECT e.*, l.titre FROM papyrus.emprunts e JOIN papyrus.livres l ON e.id_livre = l.id WHERE DATEDIFF(CURDATE(), e.date_emprunt) > 14 AND e.rendu = 0;"

# Réinitialiser BD
mysql -u root < sql/schema.sql
mysql -u root < sql/donnees_demo.sql
```

### PHP

```bash
# Tester syntaxe
php -l includes/fonctions.php

# Générer hash mot de passe
php -r "echo password_hash('MyPassword123', PASSWORD_DEFAULT);"

# Lancer script
php -f cron/send_notifications.php
```

### Logs

```bash
# Apache error log
C:\xampp\apache\logs\error.log

# PHP error log
C:\xampp\php\logs\php_error.log

# Cron notifications
C:\xampp\htdocs\papyrus\cron\notifications.log
```

---

## 🚨 Troubleshooting URLs

### 404 Not Found
- Vérifier URL correcte
- Vérifier fichier PHP existe
- Vérifier dossier racine (papyrus/)

### Erreur Connexion BD
- Vérifier MySQL lancé
- Vérifier config includes/connexion.php
- Vérifier base papyrus importée

### Fichier Non Trouvé
- Vérifier permissions dossiers
- Vérifier assets/images/ writable
- Vérifier cron/notifications.log writable

### Erreur Authentification
- Vérifier utilisateur créé
- Vérifier mot de passe
- Vérifier rôle admin

---

## 📱 Accès Mobiles

### Responsive URLs
Toutes les URLs sont responsive et fonctionnent sur:
- ✅ Desktop (> 1024px)
- ✅ Tablet (768-1024px)
- ✅ Mobile (< 768px)

### Test Mobile Chrome DevTools
```
1. F12 → DevTools
2. Clic device icon (top-left)
3. Sélectionner iPhone/iPad/Android
4. Tester navigation et formulaires
```

---

## 🎓 Endpoints API (Futur)

Actuellement pas d'API REST, mais structure prête pour:

```
GET    /api/livres                    - Lister livres
GET    /api/livres/:id               - Détails livre
POST   /api/emprunts                 - Créer emprunt
PUT    /api/emprunts/:id             - Retourner emprunt
GET    /api/notifications            - User notifications
POST   /api/auth/login               - Connexion
POST   /api/auth/register            - Inscription
```

---

## 📝 Notes Importantes

### Fichiers à Supprimer Avant Production
- `test_retards.php` (DEV)
- `test_email.php` (DEV)
- `setup_admin.php` (après création)
- `icones.php` (optionnel - ou garder comme galerie)

### Fichiers Importants
- `includes/connexion.php` - Configuration BD
- `includes/fonctions.php` - Logique métier
- `assets/css/style.css` - Styling complet
- `sql/schema.sql` - DDL BD
- `cron/send_notifications.php` - Automation

### Dossiers Critiques
- `assets/images/` - Uploads utilisateur (writable)
- `cron/` - Logs automatisation
- `sql/` - Backup BD

---

## ✅ Checklist Déploiement

- [ ] BD importée (schema + demo)
- [ ] Admin créé (setup_admin.php)
- [ ] Fichiers test supprimés
- [ ] SMTP configuré
- [ ] Cron job activé
- [ ] Permissions dossiers OK
- [ ] HTTPS activé
- [ ] Sauvegarde BD périodique

---

**Papyrus URLs - Guide Complet** ✨

*Pour toute question, consultez la documentation associée* 📚
