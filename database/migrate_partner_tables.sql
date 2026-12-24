-- AQUINTIQ - Migration definitive des tables partenaires vers les noms anglais.
-- A executer dans phpMyAdmin apres selection de la base aquintiq.
-- Les donnees des anciennes tables partenaire/partenariat sont copiees avant leur suppression.
USE aquintiq;

-- 1) Tables cibles (les tables existantes sont conservees).
CREATE TABLE IF NOT EXISTS partner (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  logo VARCHAR(150) NULL,
  type VARCHAR(60) NOT NULL DEFAULT 'Autre',
  email VARCHAR(120) NULL,
  phone VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  url VARCHAR(200) NULL,
  description TEXT NULL,
  advantages TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partnership (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partner_id INT NOT NULL,
  title VARCHAR(120) NOT NULL,
  description TEXT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  budget_dt DECIMAL(11,3) NOT NULL DEFAULT 0.000,
  status VARCHAR(30) NOT NULL DEFAULT 'En préparation',
  INDEX idx_partnership_partner (partner_id),
  CONSTRAINT fk_partnership_partner FOREIGN KEY (partner_id) REFERENCES partner(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ajouter les champs absents dans les installations plus anciennes.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='email')=0, 'ALTER TABLE partner ADD COLUMN email VARCHAR(120) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='phone')=0, 'ALTER TABLE partner ADD COLUMN phone VARCHAR(20) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='address')=0, 'ALTER TABLE partner ADD COLUMN address VARCHAR(255) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='url')=0, 'ALTER TABLE partner ADD COLUMN url VARCHAR(200) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='logo')=0, 'ALTER TABLE partner ADD COLUMN logo VARCHAR(150) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='description')=0, 'ALTER TABLE partner ADD COLUMN description TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner' AND COLUMN_NAME='advantages')=0, 'ALTER TABLE partner ADD COLUMN advantages TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partnership' AND COLUMN_NAME='description')=0, 'ALTER TABLE partnership ADD COLUMN description TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partnership' AND COLUMN_NAME='budget_dt')=0, 'ALTER TABLE partnership ADD COLUMN budget_dt DECIMAL(11,3) NOT NULL DEFAULT 0.000', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
ALTER TABLE partnership MODIFY status VARCHAR(30) NOT NULL DEFAULT 'En préparation';
UPDATE partnership SET status='En préparation' WHERE status='Brouillon';

-- 2) Table des demandes Front Office. partner_id relie une demande approuvee a sa fiche publique.
CREATE TABLE IF NOT EXISTS partner_request (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type VARCHAR(60) NOT NULL DEFAULT 'Autre',
  email VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NULL,
  address VARCHAR(255) NULL,
  url VARCHAR(200) NULL,
  message TEXT NULL,
  edit_token_hash CHAR(64) NULL,
  partner_id INT NULL,
  status ENUM('En attente','Approuvée','Refusée') NOT NULL DEFAULT 'En attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  INDEX idx_partner_request_status (status),
  INDEX idx_partner_request_partner (partner_id),
  INDEX idx_partner_request_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_request' AND COLUMN_NAME='partner_id')=0, 'ALTER TABLE partner_request ADD COLUMN partner_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_request' AND COLUMN_NAME='edit_token_hash')=0, 'ALTER TABLE partner_request ADD COLUMN edit_token_hash CHAR(64) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partner_request' AND COLUMN_NAME='reviewed_at')=0, 'ALTER TABLE partner_request ADD COLUMN reviewed_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3) Copier les anciens partenaires si la table francaise existe.
SET @has_old_partner = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenaire');
SET @logo_expr = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenaire' AND COLUMN_NAME='logo')>0, 'old.logo', 'NULL');
SET @url_expr = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenaire' AND COLUMN_NAME='url')>0, 'old.url', 'NULL');
SET @desc_expr = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenaire' AND COLUMN_NAME='description')>0, 'old.description', 'NULL');
SET @adv_expr = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenaire' AND COLUMN_NAME='advantages')>0, 'old.advantages', 'NULL');
SET @sql = IF(@has_old_partner>0,
  CONCAT('INSERT INTO partner (name,type,email,phone,address,url,logo,description,advantages,status) ',
         'SELECT old.name,old.type,old.email,old.phone,old.address,',@url_expr,',',@logo_expr,',',@desc_expr,',',@adv_expr,',old.status ',
         'FROM partenaire old LEFT JOIN partner current_partner ON current_partner.email=old.email ',
         'WHERE current_partner.id IS NULL'),
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Copier les anciennes conventions en reliant leur ancien partenaire par son e-mail.
DROP TEMPORARY TABLE IF EXISTS tmp_partner_map;
SET @has_old_partnership = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenariat');
SET @old_desc_expr = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenariat' AND COLUMN_NAME='description')>0, 'old_ps.description', 'NULL');
SET @old_budget_expr = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='partenariat' AND COLUMN_NAME='budget_dt')>0, 'COALESCE(old_ps.budget_dt,0)', '0');
SET @sql = IF(@has_old_partner>0 AND @has_old_partnership>0,
  CONCAT('CREATE TEMPORARY TABLE IF NOT EXISTS tmp_partner_map AS ',
         'SELECT old_partner.id AS old_id, new_partner.id AS new_id FROM partenaire old_partner ',
         'INNER JOIN partner new_partner ON new_partner.email=old_partner.email'),
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = IF(@has_old_partner>0 AND @has_old_partnership>0,
  CONCAT('INSERT INTO partnership (partner_id,title,description,start_date,end_date,budget_dt,status) ',
         'SELECT map.new_id,old_ps.title,',@old_desc_expr,',old_ps.start_date,old_ps.end_date,',@old_budget_expr,', ',
         'CASE WHEN old_ps.status=''Brouillon'' THEN ''En préparation'' ELSE old_ps.status END ',
         'FROM partenariat old_ps INNER JOIN tmp_partner_map map ON map.old_id=old_ps.partenaire_id ',
         'LEFT JOIN partnership existing_ps ON existing_ps.partner_id=map.new_id AND existing_ps.title=old_ps.title ',
         'AND existing_ps.start_date <=> old_ps.start_date WHERE existing_ps.id IS NULL'),
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
DROP TEMPORARY TABLE IF EXISTS tmp_partner_map;

-- 4) Toute demande deja approuvee doit avoir une fiche correspondante dans partner.
INSERT INTO partner (name,type,email,phone,address,url,description,status)
SELECT r.name,r.type,r.email,r.phone,r.address,r.url,r.message,'Actif'
FROM partner_request r
LEFT JOIN partner p ON p.email=r.email
WHERE r.status='Approuvée' AND p.id IS NULL;
UPDATE partner_request r
INNER JOIN partner p ON p.email=r.email
SET r.partner_id=p.id
WHERE r.status='Approuvée' AND r.partner_id IS NULL;

-- 5) Supprimer les anciennes tables francaises apres copie des donnees.
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS partenariat;
DROP TABLE IF EXISTS partenaire;
SET FOREIGN_KEY_CHECKS=1;

-- A partir de maintenant l'application utilise uniquement partner, partnership et partner_request.
