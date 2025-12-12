-- =====================================================
-- PAPYRUS - Système de Gestion de Bibliothèque IUC
-- Script SQL Complet - 3ème Forme Normale (3NF)
-- Moteur: MySQL InnoDB
-- Version: 1.0
-- =====================================================

-- Suppression de la base si elle existe déjà
DROP DATABASE IF EXISTS papyrus_iuc;

-- Création de la base de données
CREATE DATABASE papyrus_iuc
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE papyrus_iuc;

-- =====================================================
-- TABLE: users
-- Gestion des utilisateurs (Admin, Étudiants, Enseignants)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(50) NOT NULL UNIQUE COMMENT 'Matricule/Numéro utilisateur',
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt',
    role ENUM('admin', 'etudiant', 'enseignant') NOT NULL DEFAULT 'etudiant',
    filiere_departement VARCHAR(100) COMMENT 'Filière pour étudiant, Domaine pour enseignant',
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL,

    INDEX idx_uuid (uuid),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB COMMENT='Table des utilisateurs du système';

-- =====================================================
-- TABLE: categories
-- Catégories de livres selon le cahier des charges
-- =====================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_nom (nom)
) ENGINE=InnoDB COMMENT='Catégories de livres et documents';

-- =====================================================
-- TABLE: livres
-- Catalogue hybride (Physique + Numérique)
-- =====================================================
CREATE TABLE livres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    auteur VARCHAR(200) NOT NULL,
    category_id INT NOT NULL,
    isbn VARCHAR(17) NULL COMMENT 'NULL pour les rapports de stage',
    description TEXT,
    image_couverture VARCHAR(255) DEFAULT 'default-book.jpg',
    fichier_pdf VARCHAR(255) NULL COMMENT 'Chemin vers le fichier PDF pour ressources numériques',
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_titre (titre),
    INDEX idx_auteur (auteur),
    INDEX idx_category (category_id),
    INDEX idx_isbn (isbn)
) ENGINE=InnoDB COMMENT='Catalogue des livres et documents numériques';

-- =====================================================
-- TABLE: exemplaires
-- Gestion physique des livres (Stock)
-- =====================================================
CREATE TABLE exemplaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    livre_id INT NOT NULL,
    code_barre VARCHAR(50) NOT NULL UNIQUE,
    etat ENUM('neuf', 'bon', 'abimé') NOT NULL DEFAULT 'bon',
    statut ENUM('disponible', 'emprunté', 'reserve', 'perdu', 'maintenance') NOT NULL DEFAULT 'disponible',
    localisation VARCHAR(100) DEFAULT 'Bibliothèque Principale',
    date_acquisition TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE,
    INDEX idx_code_barre (code_barre),
    INDEX idx_livre (livre_id),
    INDEX idx_statut (statut)
) ENGINE=InnoDB COMMENT='Exemplaires physiques des livres';

-- =====================================================
-- TABLE: emprunts
-- Gestion des emprunts de livres physiques
-- =====================================================
CREATE TABLE emprunts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    exemplaire_id INT NOT NULL,
    date_emprunt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_retour_prevue DATE NOT NULL,
    date_retour_reel TIMESTAMP NULL,
    admin_validation_id INT NULL COMMENT 'Admin qui a validé l\'emprunt',
    notes TEXT COMMENT 'Notes sur l\'emprunt/retour',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (exemplaire_id) REFERENCES exemplaires(id) ON DELETE RESTRICT,
    FOREIGN KEY (admin_validation_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_exemplaire (exemplaire_id),
    INDEX idx_date_emprunt (date_emprunt),
    INDEX idx_date_retour_prevue (date_retour_prevue)
) ENGINE=InnoDB COMMENT='Historique des emprunts';

-- =====================================================
-- TABLE: logs_activite
-- Traçabilité des actions dans le système
-- =====================================================
CREATE TABLE logs_activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    table_concernee VARCHAR(50),
    enregistrement_id INT NULL,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_date (created_at)
) ENGINE=InnoDB COMMENT='Logs d\'activité du système';

-- =====================================================
-- INSERTION DES DONNÉES INITIALES
-- =====================================================

-- 1. CATÉGORIES (9 catégories définies dans le cahier des charges)
INSERT INTO categories (nom, description) VALUES
('Informatique', 'Livres et ressources en informatique, programmation, systèmes'),
('Réseaux & Télécoms', 'Documentation sur les réseaux, télécommunications, infrastructures'),
('Gestion & Comptabilité', 'Ouvrages de gestion, comptabilité, finance d\'entreprise'),
('Droit & Législation', 'Textes juridiques, droit des affaires, législation'),
('Marketing & Communication', 'Stratégies marketing, communication, relations publiques'),
('Mathématiques & Statistique', 'Mathématiques appliquées, statistiques, analyse de données'),
('Culture Générale', 'Ouvrages de culture générale, histoire, philosophie'),
('Langues & Communication', 'Apprentissage des langues, communication orale et écrite'),
('Rapports de Stage & Mémoires', 'Rapports de stage étudiants, mémoires de fin d\'études');

-- 2. UTILISATEURS DE TEST
-- Mot de passe par défaut: "password123" (Hash bcrypt)
INSERT INTO users (uuid, nom, prenom, email, password, role, filiere_departement) VALUES
-- Administrateurs
('ADMIN001', 'Kouassi', 'Marie-Claire', 'bibliotheque@iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Direction'),
('ADMIN002', 'Diabaté', 'Ibrahim', 'bibliothecaire@iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Bibliothèque'),
-- Enseignants
('ENS001', 'Touré', 'Amadou', 'a.toure@iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'enseignant', 'Informatique'),
('ENS002', 'Kone', 'Fatima', 'f.kone@iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'enseignant', 'Gestion'),
('ENS003', 'Bamba', 'Jean-Claude', 'jc.bamba@iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'enseignant', 'Réseaux'),

-- Étudiants
('ETU2024001', 'Assou', 'Kofi', 'k.assou@etudiant.iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant', 'Licence Informatique'),
('ETU2024002', 'Yao', 'Akissi', 'a.yao@etudiant.iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant', 'Master Gestion'),
('ETU2024003', 'Coulibaly', 'Seydou', 's.coulibaly@etudiant.iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant', 'Licence Réseaux'),
('ETU2024004', 'Ouattara', 'Aminata', 'a.ouattara@etudiant.iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant', 'Master Marketing'),
('ETU2024005', 'Silue', 'Mohamed', 'm.silue@etudiant.iuc.edu.ci', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant', 'Licence Informatique');

-- 3. LIVRES ÉCHANTILLONS
INSERT INTO livres (titre, auteur, category_id, isbn, description, image_couverture) VALUES
-- Informatique
('Algorithmique et Programmation', 'Thomas H. Cormen', 1, '978-2-10-059435-2', 'Introduction aux algorithmes et structures de données', 'algo-programming.jpg'),
('Architecture des Ordinateurs', 'Andrew S. Tanenbaum', 1, '978-2-7440-7749-7', 'Principes fondamentaux de l\'architecture des systèmes', 'computer-architecture.jpg'),
('Base de Données Avancées', 'Ramez Elmasri', 1, '978-2-7440-4092-7', 'Conception et administration de bases de données', 'database-advanced.jpg'),

-- Réseaux & Télécoms
('Réseaux Informatiques', 'James Kurose', 2, '978-2-7440-7654-4', 'Approche descendante des réseaux TCP/IP', 'networks-kurose.jpg'),
('Sécurité des Réseaux', 'William Stallings', 2, '978-2-7440-9234-6', 'Cryptographie et sécurité réseau', 'network-security.jpg'),

-- Gestion & Comptabilité
('Management Stratégique', 'Michael Porter', 3, '978-2-10-053421-1', 'Stratégies concurrentielles et avantage compétitif', 'strategic-management.jpg'),
('Comptabilité Générale OHADA', 'Claude Perochon', 3, '978-2-7013-1654-8', 'Comptabilité selon le système OHADA', 'comptabilite-ohada.jpg'),

-- Droit & Législation
('Droit des Affaires OHADA', 'Paul-Gérard Pougoue', 4, '978-2-275-03456-9', 'Droit uniforme des affaires en Afrique', 'droit-ohada.jpg'),

-- Marketing & Communication
('Marketing Digital', 'Dave Chaffey', 5, '978-2-7440-6543-2', 'Stratégies digitales et e-marketing', 'digital-marketing.jpg'),

-- Mathématiques & Statistique
('Statistiques Appliquées', 'Sheldon Ross', 6, '978-2-10-054321-3', 'Probabilités et statistiques pour l\'ingénieur', 'statistiques-appliquees.jpg'),

-- Langues & Communication
('English for Business', 'Cambridge University', 8, '978-0-521-75432-1', 'Anglais professionnel et commercial', 'english-business.jpg');

-- 4. RAPPORTS DE STAGE NUMÉRIQUES (Catégorie 9)
INSERT INTO livres (titre, auteur, category_id, isbn, description, fichier_pdf) VALUES
('Développement d\'une Application Mobile', 'ASSOU Kofi', 9, NULL, 'Rapport de stage - Développement mobile Android', 'rapports/2023/rapport_assou_kofi.pdf'),
('Audit Sécurité Réseau Entreprise', 'COULIBALY Seydou', 9, NULL, 'Rapport de stage - Audit sécurité infrastructure', 'rapports/2023/rapport_coulibaly_seydou.pdf'),
('Stratégie Marketing Digital PME', 'YAO Akissi', 9, NULL, 'Rapport de stage - Transformation digitale PME', 'rapports/2023/rapport_yao_akissi.pdf'),
('Implémentation ERP Sage', 'OUATTARA Aminata', 9, NULL, 'Mémoire - Déploiement solution ERP', 'rapports/2023/memoire_ouattara_aminata.pdf');

-- 5. EXEMPLAIRES PHYSIQUES
INSERT INTO exemplaires (livre_id, code_barre, etat, statut) VALUES
-- Exemplaires pour "Algorithmique et Programmation" (livre_id: 1)
(1, 'IUC001001', 'neuf', 'disponible'),
(1, 'IUC001002', 'bon', 'disponible'),
(1, 'IUC001003', 'bon', 'emprunté'),

-- Exemplaires pour "Architecture des Ordinateurs" (livre_id: 2)
(2, 'IUC002001', 'neuf', 'disponible'),
(2, 'IUC002002', 'bon', 'disponible'),

-- Exemplaires pour "Réseaux Informatiques" (livre_id: 4)
(4, 'IUC004001', 'bon', 'disponible'),
(4, 'IUC004002', 'abimé', 'disponible'),
(4, 'IUC004003', 'neuf', 'emprunté'),

-- Exemplaires pour "Management Stratégique" (livre_id: 6)
(6, 'IUC006001', 'neuf', 'disponible'),
(6, 'IUC006002', 'bon', 'disponible'),

-- Exemplaires pour autres livres
(3, 'IUC003001', 'bon', 'disponible'),
(5, 'IUC005001', 'neuf', 'disponible'),
(7, 'IUC007001', 'bon', 'disponible'),
(8, 'IUC008001', 'neuf', 'disponible'),
(9, 'IUC009001', 'bon', 'disponible'),
(10, 'IUC010001', 'neuf', 'disponible');

-- 6. EMPRUNTS ÉCHANTILLONS
INSERT INTO emprunts (user_id, exemplaire_id, date_emprunt, date_retour_prevue, admin_validation_id) VALUES
-- Emprunt en cours
(6, 3, '2024-01-15 10:30:00', '2024-01-29', 1),
(8, 9, '2024-01-20 14:15:00', '2024-02-03', 2),

-- Emprunt rendu
(7, 1, '2024-01-10 09:00:00', '2024-01-24', 1);

-- Mise à jour du statut de l'emprunt rendu
UPDATE emprunts SET date_retour_reel = '2024-01-23 16:30:00' WHERE id = 3;
UPDATE exemplaires SET statut = 'disponible' WHERE id = 1;

-- =====================================================
-- VUES UTILITAIRES
-- =====================================================

-- Vue: Catalogue complet avec disponibilité
CREATE VIEW v_catalogue_complet AS
SELECT
    l.id,
    l.titre,
    l.auteur,
    c.nom as categorie,
    l.isbn,
    l.description,
    l.image_couverture,
    l.fichier_pdf,
    l.date_ajout,
    -- Comptage des exemplaires disponibles
    COALESCE(ex.total_exemplaires, 0) as total_exemplaires,
    COALESCE(ex.exemplaires_disponibles, 0) as exemplaires_disponibles,
    -- Détermination du type de ressource
    CASE
        WHEN l.fichier_pdf IS NOT NULL THEN 'numérique'
        WHEN COALESCE(ex.total_exemplaires, 0) > 0 THEN 'physique'
        ELSE 'indisponible'
    END as type_ressource
FROM livres l
JOIN categories c ON l.category_id = c.id
LEFT JOIN (
    SELECT
        livre_id,
        COUNT(*) as total_exemplaires,
        SUM(CASE WHEN statut = 'disponible' THEN 1 ELSE 0 END) as exemplaires_disponibles
    FROM exemplaires
    GROUP BY livre_id
) ex ON l.id = ex.livre_id;

-- Vue: Emprunts actifs avec détails
CREATE VIEW v_emprunts_actifs AS
SELECT
    e.id as emprunt_id,
    u.uuid as matricule,
    u.nom,
    u.prenom,
    u.filiere_departement,
    l.titre,
    l.auteur,
    ex.code_barre,
    e.date_emprunt,
    e.date_retour_prevue,
    DATEDIFF(e.date_retour_prevue, CURDATE()) as jours_restants,
    CASE
        WHEN CURDATE() > e.date_retour_prevue THEN 'En retard'
        WHEN DATEDIFF(e.date_retour_prevue, CURDATE()) <= 3 THEN 'Bientôt dû'
        ELSE 'En cours'
    END as statut_emprunt
FROM emprunts e
JOIN users u ON e.user_id = u.id
JOIN exemplaires ex ON e.exemplaire_id = ex.id
JOIN livres l ON ex.livre_id = l.id
WHERE e.date_retour_reel IS NULL;

-- =====================================================
-- INDEX DE PERFORMANCE
-- =====================================================

-- Index composites pour optimiser les requêtes fréquentes
CREATE INDEX idx_livres_category_titre ON livres(category_id, titre);
CREATE INDEX idx_emprunts_user_date ON emprunts(user_id, date_emprunt);
CREATE INDEX idx_exemplaires_livre_statut ON exemplaires(livre_id, statut);

-- =====================================================
-- PROCÉDURES STOCKÉES UTILITAIRES
-- =====================================================

DELIMITER $$

-- Procédure: Validation d'un emprunt
CREATE PROCEDURE sp_valider_emprunt(
    IN p_matricule VARCHAR(50),
    IN p_code_barre VARCHAR(50),
    IN p_admin_id INT
)
BEGIN
    DECLARE v_user_id INT;
    DECLARE v_exemplaire_id INT;
    DECLARE v_exemplaire_statut VARCHAR(20);
    DECLARE v_date_retour DATE;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Vérifier l'utilisateur
    SELECT id INTO v_user_id
    FROM users
    WHERE uuid = p_matricule AND role IN ('etudiant', 'enseignant');

    IF v_user_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Matricule utilisateur invalide';
    END IF;

    -- Vérifier l'exemplaire
    SELECT id, statut INTO v_exemplaire_id, v_exemplaire_statut
    FROM exemplaires
    WHERE code_barre = p_code_barre;

    IF v_exemplaire_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Code-barre exemplaire invalide';
    END IF;

    IF v_exemplaire_statut != 'disponible' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Exemplaire non disponible';
    END IF;

    -- Calculer date de retour (+14 jours)
    SET v_date_retour = DATE_ADD(CURDATE(), INTERVAL 14 DAY);

    -- Créer l'emprunt
    INSERT INTO emprunts (user_id, exemplaire_id, date_retour_prevue, admin_validation_id)
    VALUES (v_user_id, v_exemplaire_id, v_date_retour, p_admin_id);

    -- Mettre à jour le statut de l'exemplaire
    UPDATE exemplaires SET statut = 'emprunté' WHERE id = v_exemplaire_id;

    COMMIT;

    SELECT 'Emprunt validé avec succès' as message, v_date_retour as date_retour_prevue;

END$$

-- Procédure: Validation d'un retour
CREATE PROCEDURE sp_valider_retour(
    IN p_code_barre VARCHAR(50),
    IN p_admin_id INT
)
BEGIN
    DECLARE v_emprunt_id INT;
    DECLARE v_exemplaire_id INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Trouver l'emprunt actif
    SELECT e.id, e.exemplaire_id INTO v_emprunt_id, v_exemplaire_id
    FROM emprunts e
    JOIN exemplaires ex ON e.exemplaire_id = ex.id
    WHERE ex.code_barre = p_code_barre
    AND e.date_retour_reel IS NULL;

    IF v_emprunt_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aucun emprunt actif trouvé pour ce code-barre';
    END IF;

    -- Marquer le retour
    UPDATE emprunts
    SET date_retour_reel = CURRENT_TIMESTAMP
    WHERE id = v_emprunt_id;

    -- Libérer l'exemplaire
    UPDATE exemplaires
    SET statut = 'disponible'
    WHERE id = v_exemplaire_id;

    COMMIT;

    SELECT 'Retour validé avec succès' as message;

END$$

DELIMITER ;

-- =====================================================
-- TRIGGERS DE TRAÇABILITÉ
-- =====================================================

DELIMITER $$

-- Trigger: Log des emprunts
CREATE TRIGGER tr_emprunt_log
AFTER INSERT ON emprunts
FOR EACH ROW
BEGIN
    INSERT INTO logs_activite (user_id, action, table_concernee, enregistrement_id, details)
    VALUES (NEW.user_id, 'EMPRUNT_CREE', 'emprunts', NEW.id,
            JSON_OBJECT('exemplaire_id', NEW.exemplaire_id, 'date_retour_prevue', NEW.date_retour_prevue));
END$$

-- Trigger: Log des retours
CREATE TRIGGER tr_retour_log
AFTER UPDATE ON emprunts
FOR EACH ROW
BEGIN
    IF NEW.date_retour_reel IS NOT NULL AND OLD.date_retour_reel IS NULL THEN
        INSERT INTO logs_activite (user_id, action, table_concernee, enregistrement_id, details)
        VALUES (NEW.user_id, 'EMPRUNT_RETOURNE', 'emprunts', NEW.id,
                JSON_OBJECT('date_retour_reel', NEW.date_retour_reel, 'en_retard', NEW.date_retour_reel > NEW.date_retour_prevue));
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- DONNÉES DE STATISTIQUES FINALES
-- =====================================================

-- Affichage des statistiques d'initialisation
SELECT
    'PAPYRUS - Base de données initialisée avec succès' as message,
    (SELECT COUNT(*) FROM users) as total_utilisateurs,
    (SELECT COUNT(*) FROM categories) as total_categories,
    (SELECT COUNT(*) FROM livres) as total_livres,
    (SELECT COUNT(*) FROM exemplaires) as total_exemplaires,
    (SELECT COUNT(*) FROM emprunts WHERE date_retour_reel IS NULL) as emprunts_actifs;
