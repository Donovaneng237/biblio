-- Schéma SQL pour le projet Bibliothèque (fichier généré depuis README_Bibliotheque.md)
-- Usage : importer ce fichier via phpMyAdmin ou la ligne de commande mysql

CREATE DATABASE IF NOT EXISTS `papyrus` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `papyrus`;

-- Table des livres
CREATE TABLE IF NOT EXISTS `livres` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `titre` VARCHAR(255) NOT NULL,
  `auteur` VARCHAR(255) NOT NULL,
  `categorie` VARCHAR(100) DEFAULT NULL,
  `annee_publication` INT DEFAULT NULL,
  `disponible` TINYINT(1) DEFAULT 1,
  `image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `mot_de_passe` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','membre') DEFAULT 'membre',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table des emprunts
CREATE TABLE IF NOT EXISTS `emprunts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_livre` INT NOT NULL,
  `id_utilisateur` INT NOT NULL,
  `date_emprunt` DATE NOT NULL,
  `date_retour` DATE DEFAULT NULL,
  `rendu` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_emprunts_livre` FOREIGN KEY (`id_livre`) REFERENCES `livres`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_emprunts_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Exemple : insérer un utilisateur admin (décommenter et remplacer le hash si vous le souhaitez)
-- Pour générer un hash de mot de passe, utilisez PHP :
-- <?php echo password_hash('votre_mot_de_passe', PASSWORD_DEFAULT); ?>
-- INSERT INTO `utilisateurs` (`nom`,`email`,`mot_de_passe`,`role`) VALUES ('Admin','admin@example.com','$2y$10$EXEMPLE_HASH_REMPLACEZ', 'admin');

-- Index utiles
CREATE INDEX idx_livres_titre ON `livres` (`titre`(100));
CREATE INDEX idx_livres_auteur ON `livres` (`auteur`(100));
