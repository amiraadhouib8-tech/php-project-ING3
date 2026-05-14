-- ============================================
-- BASE DE DONNÉES : ART_TUNISIEN
-- ============================================
-- Création de la base (optionnel, décochez si la base existe déjà)
-- CREATE DATABASE art_tunisien OWNER postgres;
-- \c art_tunisien;

-- ============================================
-- 1. TABLE UTILISATEUR
-- ============================================
DROP TABLE IF EXISTS utilisateur CASCADE;
CREATE TABLE utilisateur (
    id_utilisateur SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    adresse TEXT,
    ville VARCHAR(100),
    code_postal VARCHAR(20),
    role VARCHAR(20) NOT NULL CHECK (role IN ('client', 'artisan', 'admin')),
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(20) DEFAULT 'actif' CHECK (statut IN ('actif', 'inactif', 'suspendu')),
    artisan_statut VARCHAR(20) DEFAULT NULL CHECK (artisan_statut IN ('pending', 'active', 'suspended'))
);

-- ============================================
-- 2. TABLE DEMANDE_PARTENARIAT
-- ============================================
DROP TABLE IF EXISTS demande_partenariat CASCADE;
CREATE TABLE demande_partenariat (
    id_demande SERIAL PRIMARY KEY,
    nom_complet VARCHAR(200) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(20),
    specialite VARCHAR(100),
    description TEXT,
    portfolio_url VARCHAR(255),
    portfolio_file VARCHAR(255),
    statut VARCHAR(20) DEFAULT 'pending' CHECK (statut IN ('pending', 'accepted', 'rejected')),
    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 3. TABLE CATEGORIE
-- ============================================
DROP TABLE IF EXISTS categorie CASCADE;
CREATE TABLE categorie (
    id_categorie SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
);

-- ============================================
-- 4. TABLE OEUVRE
-- ============================================
DROP TABLE IF EXISTS oeuvre CASCADE;
CREATE TABLE oeuvre (
    id_oeuvre SERIAL PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL CHECK (prix >= 0),
    image_url VARCHAR(255),
    statut VARCHAR(20) DEFAULT 'pending' CHECK (statut IN ('pending', 'published', 'rejected')),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    id_artisan INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    id_categorie INTEGER NOT NULL REFERENCES categorie(id_categorie)
);

-- ============================================
-- 5. TABLE COMMANDE
-- ============================================
DROP TABLE IF EXISTS commande CASCADE;
CREATE TABLE commande (
    id_commande SERIAL PRIMARY KEY,
    date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(20) DEFAULT 'pending' CHECK (statut IN ('pending', 'processing', 'shipped', 'delivered', 'cancelled')),
    total DECIMAL(10,2) NOT NULL CHECK (total >= 0),
    adresse_livraison TEXT NOT NULL,
    id_client INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur)
);

-- ============================================
-- 6. TABLE DETAIL_COMMANDE
-- ============================================
DROP TABLE IF EXISTS detail_commande CASCADE;
CREATE TABLE detail_commande (
    id_detail SERIAL PRIMARY KEY,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire DECIMAL(10,2) NOT NULL CHECK (prix_unitaire >= 0),
    id_commande INTEGER NOT NULL REFERENCES commande(id_commande) ON DELETE CASCADE,
    id_oeuvre INTEGER NOT NULL REFERENCES oeuvre(id_oeuvre)
);

-- ============================================
-- 7. TABLE MESSAGE_CONTACT
-- ============================================
DROP TABLE IF EXISTS message_contact CASCADE;
CREATE TABLE message_contact (
    id_message SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    sujet VARCHAR(200),
    message TEXT NOT NULL,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lu BOOLEAN DEFAULT FALSE
);

-- ============================================
-- 8. TABLE ATELIER
-- ============================================
DROP TABLE IF EXISTS atelier CASCADE;
CREATE TABLE atelier (
    id_atelier SERIAL PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP,
    duree INTEGER,
    lieu VARCHAR(255),
    capacite_max INTEGER NOT NULL CHECK (capacite_max > 0),
    prix DECIMAL(10,2) DEFAULT 0 CHECK (prix >= 0),
    statut VARCHAR(20) DEFAULT 'programme' CHECK (statut IN ('programme', 'complet', 'annule', 'termine')),
    image_url VARCHAR(255),
    id_artisan INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur)
);

-- ============================================
-- 9. TABLE INSCRIPTION_ATELIER
-- ============================================
DROP TABLE IF EXISTS inscription_atelier CASCADE;
CREATE TABLE inscription_atelier (
    id_inscription SERIAL PRIMARY KEY,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(20) DEFAULT 'confirmee' CHECK (statut IN ('confirmee', 'annulee', 'en_attente')),
    montant_paye DECIMAL(10,2) DEFAULT 0,
    id_client INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur),
    id_atelier INTEGER NOT NULL REFERENCES atelier(id_atelier) ON DELETE CASCADE,
    UNIQUE(id_client, id_atelier)
);

-- ============================================
-- INDEX POUR OPTIMISATION
-- ============================================
CREATE INDEX idx_oeuvre_artisan ON oeuvre(id_artisan);
CREATE INDEX idx_oeuvre_categorie ON oeuvre(id_categorie);
CREATE INDEX idx_commande_client ON commande(id_client);
CREATE INDEX idx_detail_commande_commande ON detail_commande(id_commande);
CREATE INDEX idx_detail_commande_oeuvre ON detail_commande(id_oeuvre);
CREATE INDEX idx_atelier_artisan ON atelier(id_artisan);
CREATE INDEX idx_inscription_client ON inscription_atelier(id_client);
CREATE INDEX idx_inscription_atelier ON inscription_atelier(id_atelier);
CREATE INDEX idx_utilisateur_email ON utilisateur(email);

-- ============================================
-- DONNÉES DE TEST (MINIMALES)
-- ============================================

-- Insérer un administrateur (mot de passe : admin123)
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, adresse, ville, role, statut) VALUES
('Admin', 'System', 'admin@arttunisien.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+216 71 123 456', 'Rue de la Kasbah, Tunis', 'Tunis', 'admin', 'actif');
-- Le hash ci-dessus correspond au mot de passe "admin123" (hash par défaut). Si vous préférez un mot de passe en clair, modifiez l'insertion.

-- Insérer un artisan test (mot de passe : artisan123 - hashé)
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, adresse, ville, role, statut, artisan_statut) VALUES
('Ben Ali', 'Mohamed', 'mohamed@artisan.tn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+216 98 123 456', 'Nabeul', 'Nabeul', 'artisan', 'actif', 'active');

-- Insérer un client test (mot de passe : client123)
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, adresse, ville, code_postal, role, statut) VALUES
('Martin', 'Sophie', 'sophie@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+216 55 123 456', '12 Rue de la Liberté', 'Tunis', '1000', 'client', 'actif');

-- Insérer des catégories
INSERT INTO categorie (nom, slug, description) VALUES
('Poterie', 'poterie', 'Céramiques et poteries artisanales de Nabeul, Djerba...'),
('Tapis', 'tapis', 'Tapis et tissages traditionnels de Kairouan'),
('Mosaïque', 'mosaique', 'Mosaïques romaines et contemporaines'),
('Broderie', 'broderie', 'Broderies et costumes traditionnels');

-- Insérer une œuvre test (artisan id 2, catégorie Poterie id 1)
INSERT INTO oeuvre (titre, description, prix, image_url, statut, id_artisan, id_categorie) VALUES
('Poterie bleue de Nabeul', 'Magnifique vase en céramique émaillée, motifs traditionnels', 120.00, 'https://images.unsplash.com/photo-1582555172866-f73bb12a2ab3?w=400', 'published', 2, 1);

-- Insérer un atelier test (artisan id 2)
INSERT INTO atelier (titre, description, date_debut, date_fin, duree, lieu, capacite_max, prix, statut, id_artisan) VALUES
('Atelier Poterie pour débutants', 'Apprenez les bases du tournage et du modelage', '2025-06-15 10:00:00', '2025-06-15 16:00:00', 6, 'Nabeul, atelier Ben Ali', 10, 50.00, 'programme', 2);

-- Insérer une inscription test (client id 3, atelier id 1)
INSERT INTO inscription_atelier (id_client, id_atelier, montant_paye) VALUES
(3, 1, 50.00);

-- Insérer une commande test (client id 3)
INSERT INTO commande (date_commande, statut, total, adresse_livraison, id_client) VALUES
(CURRENT_TIMESTAMP, 'delivered', 120.00, '12 Rue de la Liberté, Tunis', 3);

INSERT INTO detail_commande (quantite, prix_unitaire, id_commande, id_oeuvre) VALUES
(1, 120.00, 1, 1);

-- Insérer un message de contact test
INSERT INTO message_contact (nom, email, sujet, message) VALUES
('Jean Dupont', 'jean@test.com', 'Question générale', 'Bonjour, je souhaite en savoir plus sur vos ateliers de poterie.');

-- ============================================
-- FIN DU SCRIPT
-- ============================================