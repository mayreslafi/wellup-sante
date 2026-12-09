-- =====================================================================
--  WELLUP — Module 05 · Gestion des objectifs
--  MariaDB / MySQL (XAMPP) — InnoDB, utf8mb4
--  Import : phpMyAdmin > Importer > ce fichier (réimportable sans perte :
--  CREATE ... IF NOT EXISTS et INSERT IGNORE).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS wellup_objectifs
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE wellup_objectifs;

-- ---------------------------------------------------------------------
-- users : table du Module 1 (Gestion des utilisateurs).
-- Si le module 1 est déjà installé dans la même base, cette table existe
-- déjà et le IF NOT EXISTS la laisse intacte : le module 5 réutilise le
-- même user_id. Elle est créée ici pour que le module fonctionne seul.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom           VARCHAR(80)  NOT NULL,
  email         VARCHAR(150) NOT NULL,
  mot_de_passe  VARCHAR(255) NOT NULL,              -- empreinte password_hash()
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 1) categories_objectif : catégories gérées par l'administrateur
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories_objectif (
  id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(60)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorie_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) objectifs : objectifs personnels des utilisateurs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS objectifs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  categorie_id  INT UNSIGNED NOT NULL,
  titre         VARCHAR(150) NOT NULL,
  description   TEXT NULL,
  date_debut    DATE NOT NULL,
  date_fin      DATE NOT NULL,
  statut        ENUM('en_cours','atteint','abandonne') NOT NULL DEFAULT 'en_cours',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_obj_user (user_id),
  KEY idx_obj_statut (statut),
  CONSTRAINT fk_obj_categorie FOREIGN KEY (categorie_id)
    REFERENCES categories_objectif (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_obj_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_obj_dates CHECK (date_fin > date_debut),
  CONSTRAINT chk_obj_titre CHECK (CHAR_LENGTH(titre) BETWEEN 3 AND 150)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) etapes_objectif : petites étapes d'un objectif (max 10, règle PHP)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS etapes_objectif (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  objectif_id  INT UNSIGNED NOT NULL,
  titre        VARCHAR(150) NOT NULL,
  est_terminee TINYINT(1) NOT NULL DEFAULT 0,
  date_limite  DATE NULL,
  PRIMARY KEY (id),
  KEY idx_etape_obj (objectif_id),
  CONSTRAINT fk_etape_obj FOREIGN KEY (objectif_id)
    REFERENCES objectifs (id) ON DELETE CASCADE,
  CONSTRAINT chk_etape_terminee CHECK (est_terminee IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4) suivis_objectif (optionnelle) : historique de la progression
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS suivis_objectif (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  objectif_id INT UNSIGNED NOT NULL,
  date_suivi  DATE NOT NULL,
  pourcentage TINYINT UNSIGNED NOT NULL,
  note        VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_suivi_obj (objectif_id),
  CONSTRAINT fk_suivi_obj FOREIGN KEY (objectif_id)
    REFERENCES objectifs (id) ON DELETE CASCADE,
  CONSTRAINT chk_suivi_pct CHECK (pourcentage <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Données de départ
-- ---------------------------------------------------------------------
INSERT IGNORE INTO categories_objectif (nom) VALUES
  ('Sommeil'), ('Nutrition'), ('Mental'), ('Habitude'), ('Général');

-- Compte administrateur (rôle admin) : le mot de passe n'est PAS écrit ici,
-- seule son empreinte password_hash() est stockée.
INSERT IGNORE INTO users (nom, email, mot_de_passe, role) VALUES
  ('Administrateur', 'admin@wellup.tn',
   '$2y$10$BANlsPW.PLqNGhxqaEZ7d.h5xhb5q/AQq9WBGgh2zYNAmQCF7m4Qi', 'admin');
