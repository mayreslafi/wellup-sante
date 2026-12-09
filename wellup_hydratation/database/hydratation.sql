-- =========================================================
--  Module HYDRATATION (WellUp) — Script d'installation MySQL / MariaDB
--  Compatible XAMPP (MariaDB 10.4+) et phpMyAdmin.
--
--  Import : phpMyAdmin > onglet "Importer" > choisir ce fichier > "Importer".
--  Le script crée la base `sante_hydratation` et ses 2 tables :
--    1. consommation_eau : saisie par l'utilisateur simple (FrontOffice)
--    2. reponse          : saisie par le répondeur (BackOffice) :
--                          statut « acceptee » ou « refusee » + message.
--                          Une consommation sans réponse est « en attente ».
--  Il peut être relancé sans risque : il ne supprime aucune donnée existante.
-- =========================================================

SET NAMES utf8mb4;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `sante_hydratation`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `sante_hydratation`;

-- ---------------------------------------------------------
-- Table 1 : consommation_eau  (table parente)
-- Une prise d'eau enregistrée par un utilisateur simple.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `consommation_eau` (
  `id_consommation`    INT(11)      NOT NULL AUTO_INCREMENT,
  `utilisateur`        VARCHAR(50)  NOT NULL,
  `quantite`           INT(11)      NOT NULL COMMENT 'en millilitres',
  `date_consommation`  DATE         NOT NULL,
  `heure_consommation` TIME         NOT NULL,
  `remarque`           VARCHAR(255) DEFAULT NULL COMMENT 'note facultative',
  `type_boisson`       VARCHAR(20)  NOT NULL DEFAULT 'eau' COMMENT 'eau, the, tisane, jus, lait, soupe',
  PRIMARY KEY (`id_consommation`),
  KEY `idx_consommation_utilisateur_date` (`utilisateur`, `date_consommation`),
  CONSTRAINT `chk_quantite`
    CHECK (`quantite` > 0 AND `quantite` <= 2000),
  CONSTRAINT `chk_type_boisson`
    CHECK (`type_boisson` IN ('eau', 'the', 'tisane', 'jus', 'lait', 'soupe'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Base déjà installée avec une version précédente du script : ajoute la colonne
-- type_boisson sans toucher aux données existantes (elles reçoivent 'eau').
ALTER TABLE `consommation_eau`
  ADD COLUMN IF NOT EXISTS `type_boisson` VARCHAR(20) NOT NULL DEFAULT 'eau'
  COMMENT 'eau, the, tisane, jus, lait, soupe' AFTER `remarque`;
ALTER TABLE `consommation_eau`
  ADD CONSTRAINT IF NOT EXISTS `chk_type_boisson`
    CHECK (`type_boisson` IN ('eau', 'the', 'tisane', 'jus', 'lait', 'soupe'));

-- ---------------------------------------------------------
-- Table 2 : reponse  (table enfant)
-- Réponse du répondeur à une consommation.
-- Clé étrangère id_consommation -> consommation_eau.id_consommation
-- (UNIQUE : une seule réponse par consommation ;
--  supprimer la consommation supprime sa réponse : ON DELETE CASCADE).
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reponse` (
  `id_reponse`      INT(11)      NOT NULL AUTO_INCREMENT,
  `id_consommation` INT(11)      NOT NULL,
  `statut`          VARCHAR(10)  NOT NULL COMMENT 'acceptee ou refusee',
  `message`         VARCHAR(500) NOT NULL,
  `date_reponse`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reponse`),
  UNIQUE KEY `uk_reponse_consommation` (`id_consommation`),
  CONSTRAINT `fk_reponse_consommation`
    FOREIGN KEY (`id_consommation`) REFERENCES `consommation_eau` (`id_consommation`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `chk_statut`
    CHECK (`statut` IN ('acceptee', 'refusee')),
  CONSTRAINT `chk_message`
    CHECK (CHAR_LENGTH(`message`) BETWEEN 2 AND 500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- Aucune donnée n'est insérée : les consommations sont créées
-- depuis le FrontOffice et les réponses depuis le BackOffice.
--
-- JOINTURE utilisée par l'application (consommations + réponse éventuelle) :
--
-- SELECT c.id_consommation, c.utilisateur, c.date_consommation,
--        c.heure_consommation, c.quantite, c.type_boisson, r.id_reponse, r.statut, r.message, r.date_reponse
-- FROM consommation_eau c
-- LEFT JOIN reponse r ON r.id_consommation = c.id_consommation
-- ORDER BY c.date_consommation DESC, c.heure_consommation DESC;
--
-- Liste des réponses avec la consommation concernée :
--
-- SELECT r.id_reponse, r.statut, r.message, r.date_reponse,
--        c.utilisateur, c.quantite, c.date_consommation
-- FROM reponse r
-- INNER JOIN consommation_eau c ON c.id_consommation = r.id_consommation
-- ORDER BY r.date_reponse DESC;
-- ---------------------------------------------------------
