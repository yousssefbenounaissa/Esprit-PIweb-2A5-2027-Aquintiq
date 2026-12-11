-- Module Partenaires : à exécuter dans phpMyAdmin (onglet SQL, base « aquintiq ») si la base a été importée avant ce module. Réexécutable sans danger (MariaDB / XAMPP).
-- 1) nouvelles colonnes des partenaires
ALTER TABLE partner ADD COLUMN IF NOT EXISTS email VARCHAR(120) NULL AFTER type;
ALTER TABLE partner ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL AFTER email;
ALTER TABLE partner ADD COLUMN IF NOT EXISTS address VARCHAR(255) NULL AFTER phone;
ALTER TABLE partner ADD COLUMN IF NOT EXISTS description TEXT NULL;
ALTER TABLE partner ADD COLUMN IF NOT EXISTS advantages TEXT NULL;
ALTER TABLE partner MODIFY COLUMN logo VARCHAR(60) NULL;
-- 2) nouvelles colonnes des partenariats + statuts
ALTER TABLE partnership ADD COLUMN IF NOT EXISTS description TEXT NULL AFTER title;
ALTER TABLE partnership ADD COLUMN IF NOT EXISTS budget_dt DECIMAL(11,3) NOT NULL DEFAULT 0;
ALTER TABLE partnership MODIFY COLUMN status ENUM('Brouillon','En préparation','En cours','Terminé') NOT NULL DEFAULT 'En préparation';
UPDATE partnership SET status = 'En préparation' WHERE status = 'Brouillon';
ALTER TABLE partnership MODIFY COLUMN status ENUM('En préparation','En cours','Terminé') NOT NULL DEFAULT 'En préparation';
-- 3) demandes de partenariat
CREATE TABLE IF NOT EXISTS partner_request (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, type VARCHAR(60) NOT NULL DEFAULT 'Autre', email VARCHAR(120) NOT NULL, phone VARCHAR(20), address VARCHAR(255),
  url VARCHAR(200), message TEXT, status ENUM('En attente','Approuvée','Refusée') NOT NULL DEFAULT 'En attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME NULL
) ENGINE=InnoDB;
