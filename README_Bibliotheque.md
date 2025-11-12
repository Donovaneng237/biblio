
# 📚 Projet de Gestion de Bibliothèque

## 🧩 Description
Ce projet est une application web de gestion de bibliothèque développée en **HTML**, **CSS**, **JavaScript** et **PHP**.  
Elle permet de gérer les livres, les utilisateurs et les emprunts de manière simple et intuitive.

---

## 🎯 Objectifs
- Gérer les livres (ajout, modification, suppression)
- Gérer les emprunts et retours
- Gérer les utilisateurs (membres et administrateurs)
- Permettre la recherche et le filtrage des livres
- Offrir un tableau de bord administratif

---

## 🏗️ Structure du projet

```
bibliotheque/
│
├── index.php
├── livres.php
├── details.php
├── emprunt.php
│
├── admin/
│   ├── dashboard.php
│   ├── ajout_livre.php
│   ├── gestion_emprunts.php
│   └── gestion_utilisateurs.php
│
├── includes/
│   ├── connexion.php
│   ├── header.php
│   ├── footer.php
│   └── fonctions.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── script.js
│   └── images/
│
└── README.md
```

---

## 🗄️ Base de données (MySQL)
```sql
CREATE TABLE livres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(255),
  auteur VARCHAR(255),
  categorie VARCHAR(100),
  annee_publication INT,
  disponible BOOLEAN DEFAULT 1,
  image VARCHAR(255)
);

CREATE TABLE utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100),
  email VARCHAR(100) UNIQUE,
  mot_de_passe VARCHAR(255),
  role ENUM('admin', 'membre') DEFAULT 'membre'
);

CREATE TABLE emprunts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_livre INT,
  id_utilisateur INT,
  date_emprunt DATE,
  date_retour DATE,
  rendu BOOLEAN DEFAULT 0,
  FOREIGN KEY (id_livre) REFERENCES livres(id),
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)
);
```

---

## ⚙️ Fonctionnalités principales
- 🔍 Recherche et tri des livres
- 🧾 Emprunt et retour de livres
- 👤 Authentification (connexion / inscription)
- 🛠️ Espace administrateur
- 📊 Tableau de bord statistique

---

## 🎨 Design
- Design moderne et sobre (palette bleu nuit, blanc et doré)
- Mise en page en **Flexbox** / **Grid**
- Animations JavaScript légères
- Interface responsive pour ordinateurs et mobiles

---

## 🚀 Installation
1. Clonez le projet :
   ```bash
   git clone https://github.com/votre-utilisateur/bibliotheque.git
   ```
2. Configurez la base de données dans `includes/connexion.php`
3. Lancez votre serveur local (XAMPP, WAMP, etc.)
4. Accédez au projet via `http://localhost/bibliotheque`

---

## 👨‍💻 Auteur
**Prince Ngoula**  
Projet académique - Gestion de Bibliothèque  
Langages : HTML, CSS, JavaScript, PHP, MySQL
