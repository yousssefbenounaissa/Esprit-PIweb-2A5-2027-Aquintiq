-- AQUINTIQ : correction du module Partenaires
-- À importer dans phpMyAdmin > base aquintiq > Importer.
-- Cette migration est réexécutable : elle crée partner_request si absente
-- et ajoute les colonnes facultatives de fiche détaillée uniquement si elles manquent.

CREATE TABLE IF NOT EXISTS partner_request (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type VARCHAR(60) NOT NULL DEFAULT 'Autre',
  email VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  url VARCHAR(200) NULL,
  message TEXT NULL,
  status ENUM('En attente','Approuvée','Refusée') NOT NULL DEFAULT 'En attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  INDEX idx_partner_request_status (status),
  INDEX idx_partner_request_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La table partenaire existe déjà dans la base utilisée par l'application.
SET @db_name = DATABASE();

SET @sql = IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='partenaire' AND COLUMN_NAME='description'),
  'SELECT 1',
  'ALTER TABLE partenaire ADD COLUMN description TEXT NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='partenaire' AND COLUMN_NAME='advantages'),
  'SELECT 1',
  'ALTER TABLE partenaire ADD COLUMN advantages TEXT NULL'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
