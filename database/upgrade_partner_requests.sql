-- À importer une seule fois dans la base AQUINTIQ (phpMyAdmin > Importer).
-- Les demandes restent en attente jusqu'à la décision d'un administrateur.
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
