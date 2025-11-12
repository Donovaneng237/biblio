-- Données de démonstration pour la bibliothèque Papyrus
-- À importer après schema.sql

USE `papyrus`;

-- Insérer des livres de démonstration
INSERT INTO `livres` (`titre`, `auteur`, `categorie`, `annee_publication`, `disponible`) VALUES
('Le Seigneur des Anneaux', 'J.R.R. Tolkien', 'Fantasy', 1954, 1),
('Harry Potter à l''école des sorciers', 'J.K. Rowling', 'Fantasy', 1997, 1),
('1984', 'George Orwell', 'Science-Fiction', 1949, 1),
('Fondation', 'Isaac Asimov', 'Science-Fiction', 1951, 1),
('Le Hobbit', 'J.R.R. Tolkien', 'Fantasy', 1937, 1),
('Dune', 'Frank Herbert', 'Science-Fiction', 1965, 1),
('Les Misérables', 'Victor Hugo', 'Classique', 1862, 1),
('Orgeuil et Préjugés', 'Jane Austen', 'Classique', 1813, 1),
('Le Crime et le Châtiment', 'Fiodor Dostoïevski', 'Classique', 1866, 1),
('La Guerre et la Paix', 'Léon Tolstoï', 'Classique', 1869, 1),
('Le Nom du Vent', 'Patrick Rothfuss', 'Fantasy', 2007, 1),
('L''Alchimiste', 'Paulo Coelho', 'Développement personnel', 1988, 1),
('Sapiens', 'Yuval Noah Harari', 'Histoire', 2011, 1),
('Brève Histoire du Temps', 'Stephen Hawking', 'Science', 1988, 1),
('Atomic Habits', 'James Clear', 'Développement personnel', 2018, 1);
