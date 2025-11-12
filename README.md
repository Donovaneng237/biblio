# 📚 Projet Papyrus — Gestion de Bibliothèque

Application web de gestion de bibliothèque en PHP/MySQL avec authentification, emprunt de livres et espace administrateur.

## 🎯 Fonctionnalités implémentées

- **🔐 Authentification** : inscription, connexion, gestion de sessions
- **📖 Gestion des livres** : listing avec pagination/recherche, détails, emprunt/retour
- **👤 Espace membre** : profil, historique d'emprunts
- **⚙️ Espace admin** : CRUD complet des livres (ajout, édition, suppression), upload d'images
- **🔒 Sécurité de base** : mots de passe hachés (password_hash), tokens CSRF, validation uploads
- **🔔 Système de notifications** : badge de retard, emails de rappel, page dédiée

## 🎨 Icônes & Design

Le projet utilise des **icônes SVG gratuites** de services comme :
- **Flaticon** : https://www.flaticon.com/
- **Feather Icons** : https://feathericons.com/
- **Font Awesome Free** : https://fontawesome.com/

Les icônes sont intégrées **inline en SVG** pour éviter les requêtes HTTP.

### Icônes Utilisées

| Contexte | Icônes | Source |
|----------|--------|--------|
| Navigation | 🏠 Accueil, 📖 Livres, 👤 Mon compte, 📬 Notifications | Flaticon (Free) |
| Livres | 📖 Titre, ✍️ Auteur, 📅 Date, 🏷️ Catégorie | Flaticon |
| Emprunts | 📤 Emprunter, ✅ Retourner, ⏰ Retard, 📋 Historique | Flaticon |
| Admin | 🛠️ Admin, 📚 Livres, 👥 Utilisateurs, 📧 Notifications | Flaticon |

## 🚀 Installation rapide (XAMPP Windows)

### 1. Cloner/télécharger le projet
```powershell
# Le projet est déjà dans C:\xampp\htdocs\papyrus
cd C:\xampp\htdocs\papyrus
```

### 2. Importer la base de données
```powershell
# Assurez-vous que MySQL est démarré dans XAMPP
# Importer le schéma :
mysql -u root < .\sql\schema.sql

# Vérifier (optionnel) :
mysql -u root -e "SHOW DATABASES;"
mysql -u root -e "USE papyrus; SHOW TABLES;"
```

### 3. Configurer la connexion DB (si besoin)
Ouvrez `includes/connexion.php` et modifiez si nécessaire :
- `DB_HOST` : 127.0.0.1 (défaut)
- `DB_NAME` : papyrus (défaut)
- `DB_USER` : root (défaut XAMPP)
- `DB_PASS` : '' (vide par défaut XAMPP)

### 4. Créer un compte administrateur
**Option A : Via le formulaire web (facile)**
1. Accédez à http://localhost/papyrus/setup_admin.php
2. Remplissez le formulaire pour créer un admin

**Option B : Via PowerShell (CLI)**
```powershell
# Générer un hash de mot de passe
C:\xampp\php\php.exe -r "echo password_hash('MonMotDePasse123', PASSWORD_DEFAULT).PHP_EOL;"
# Copiez le hash retourné (commence par $2y$)

# Insérer l'admin en base (remplacez HASH_ICI par le hash copié)
mysql -u root -e "INSERT INTO papyrus.utilisateurs (nom,email,mot_de_passe,role) VALUES ('Admin','admin@example.com','HASH_ICI','admin');"
```

### 5. Assurer les permissions (images)
Le dossier `assets/images/` doit être inscriptible :
```powershell
# Sous Windows XAMPP, généralement OK. Si erreur lors d'upload :
# - Via l'explorateur : clic droit sur assets/images/ > Propriétés > Sécurité
# - Ou : donner droits plein accès à SYSTEM et Utilisateurs
```

## 🧪 Tests locaux — Parcours utilisateur

### 1. Démarrer XAMPP
- Lancez le panneau XAMPP
- Démarrez **Apache** et **MySQL**

### 2. Accéder à l'appli
```
http://localhost/papyrus/
```

### 3. Tester le flux utilisateur
1. **Inscription** (http://localhost/papyrus/inscription.php) :
   - Créez un compte utilisateur (role = 'membre' automatiquement)
   - Vérifiez le message de succès

2. **Connexion** (http://localhost/papyrus/connexion.php) :
   - Connectez-vous avec votre compte
   - Vérifiez que le header affiche "Mon compte" et "Se déconnecter"

3. **Livres** (http://localhost/papyrus/livres.php) :
   - Vérifiez l'affichage (aucun livre au démarrage, c'est normal)
   - Testez la recherche / tri

4. **Admin** (http://localhost/papyrus/admin/gestion_livres.php) :
   - Connectez-vous en admin (si créé via setup_admin.php)
   - Allez sur "Admin" dans le header
   - Cliquez "Ajouter un nouveau livre"
   - Remplissez : titre, auteur, catégorie, année, image
   - Uploadez une image (JPG, PNG, GIF, WebP ; max 2MB)
   - Vérifiez que le livre s'ajoute à la liste

5. **Détails & Emprunt** (http://localhost/papyrus/details.php?id=1) :
   - Ouvrez un livre créé
   - Cliquez "Emprunter ce livre" (si connecté en tant que membre)
   - Allez sur "Mon compte" (http://localhost/papyrus/profil.php)
   - Vérifiez que le livre s'affiche dans vos emprunts
   - Cliquez "Retourner" pour simuler un retour

## 📁 Structure du projet

```
papyrus/
├── index.php                      # Accueil
├── livres.php                     # Listing avec pagination/recherche
├── details.php                    # Détails et formulaires emprunt/retour
├── emprunt.php                    # Traitement emprunt/retour
├── connexion.php                  # Formulaire connexion
├── inscription.php                # Formulaire inscription
├── logout.php                     # Déconnexion
├── profil.php                     # Profil utilisateur + emprunts
├── setup_admin.php                # Utilitaire création admin
│
├── includes/
│   ├── connexion.php              # Config PDO + getPDO()
│   ├── header.php                 # Entête, nav, session
│   ├── footer.php                 # Pied de page
│   └── fonctions.php              # Utilitaires (e(), getBooks(), CRUD, CSRF, etc.)
│
├── admin/
│   ├── dashboard.php              # Tableau de bord
│   ├── ajout_livre.php            # Ajout livre + upload
│   ├── edit_livre.php             # Édition livre
│   ├── gestion_livres.php         # Liste et suppression
│   ├── gestion_emprunts.php       # Gestion emprunts (stub)
│   └── gestion_utilisateurs.php   # Gestion utilisateurs (stub)
│
├── assets/
│   ├── css/style.css              # Styles (bleu nuit, blanc, doré)
│   ├── js/script.js               # Scripts (validations légères)
│   └── images/                    # Dossier pour images uploadées
│
├── sql/
│   └── schema.sql                 # Schéma MySQL
│
└── README.md                      # Ce fichier
```

## 🔐 Sécurité

- **Mots de passe** : hachés avec `password_hash(PASSWORD_DEFAULT)`
- **CSRF** : tokens en session (validation via `verifyCsrfToken()`)
- **Uploads** : validation MIME réelle, taille max 2MB, noms sécurisés
- **Accès admin** : protégé par `requireAdmin()` qui vérifie `$_SESSION['user_role'] === 'admin'`
- **Injections SQL** : requêtes préparées via PDO partout
- **XSS** : échappement HTML via fonction `e()` sur les sorties

## 🛠️ Configuration avancée (optionnel)

### Changer le nom de la base de données
1. Ouvrez `includes/connexion.php`
2. Remplacez `define('DB_NAME', 'papyrus');` par ex. `'bibliotheque'`
3. Modifiez `sql/schema.sql` : remplacez `CREATE DATABASE IF NOT EXISTS papyrus` par le nouveau nom
4. Réimportez le schéma

### Ajouter plus d'admins
- Connectez-vous en admin et modifiez la colonne `role` des utilisateurs dans `admin/gestion_utilisateurs.php` (à compléter)
- Ou via PhpMyAdmin : http://localhost/phpmyadmin → table `papyrus.utilisateurs` → change role à 'admin'

## 📝 Notes de développement

- **Framework** : PHP vanilla (pas Laravel/Symfony pour simplicité)
- **Database** : MySQL 5.7+
- **PHP Version** : 7.4+ (XAMPP inclus par défaut)
- **Web Server** : Apache (XAMPP)

### Améliorations futures
- [ ] Gestion des emprunts admin (prolongation, rappels)
- [ ] Upload d'images avec miniature/optimisation
- [ ] Notifications email (retard emprunt)
- [ ] API REST pour mobile
- [ ] Tests unitaires (PHPUnit)
- [ ] Rate limiting connexions
- [ ] 2FA (authentification double)

## 👨‍💻 Auteur

**Prince Ngoula** — Projet académique de gestion de bibliothèque\
Langages : HTML, CSS, JavaScript, PHP, MySQL

---

**Besoin d'aide ?**
- Consultez le fichier `sql/schema.sql` pour la structure DB
- Vérifiez `includes/connexion.php` pour les erreurs de connexion
- Testez via http://localhost/papyrus/setup_admin.php si problème admin
