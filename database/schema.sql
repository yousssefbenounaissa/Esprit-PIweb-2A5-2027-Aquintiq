-- AQUINTIQ – schéma MySQL (aligné sur le diagramme de classes). Import : phpMyAdmin > Importer
CREATE DATABASE IF NOT EXISTS aquintiq CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE aquintiq;

CREATE TABLE role (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(30) NOT NULL UNIQUE) ENGINE=InnoDB;
INSERT INTO role (name) VALUES ('Agriculteur'),('Technicien'),('Administrateur'),('Acheteur');

CREATE TABLE user (
  id INT AUTO_INCREMENT PRIMARY KEY, role_id INT NOT NULL, name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, phone VARCHAR(20), photo VARCHAR(255) NULL,
  FOREIGN KEY (role_id) REFERENCES role(id)
) ENGINE=InnoDB;

-- Mot de passe oublié : jeton à usage unique (seul son hachage SHA-256 est stocké), valable 1 heure
CREATE TABLE password_reset (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Module Fermes
CREATE TABLE farm (
  id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, technician_id INT NULL,
  name VARCHAR(80) NOT NULL, region VARCHAR(60), area_ha DECIMAL(8,2),
  water_source ENUM('Puits','Forage','Réseau SONEDE','Barrage / oued','Eau de pluie') NULL, description VARCHAR(255) NULL,
  latitude DECIMAL(9,6) NULL, longitude DECIMAL(9,6) NULL,
  FOREIGN KEY (owner_id) REFERENCES user(id), FOREIGN KEY (technician_id) REFERENCES user(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE crop (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, water_need_mm INT) ENGINE=InnoDB;
CREATE TABLE plot (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, crop_id INT NULL, label VARCHAR(40) NOT NULL,
  area_ha DECIMAL(8,2), soil_moisture TINYINT UNSIGNED,
  soil_type ENUM('Argileux','Sableux','Limoneux','Calcaire','Mixte') NULL,
  irrigation_type ENUM('Goutte-à-goutte','Aspersion','Gravitaire','Manuel') NULL,
  ph DECIMAL(3,1) NULL, planting_date DATE NULL, notes VARCHAR(255) NULL,
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (crop_id) REFERENCES crop(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE farm_technician (
  farm_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (farm_id, user_id),
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT INTO crop (name, water_need_mm) VALUES ('Tomate',600),('Pomme de terre',500),('Olivier',400),('Blé',450),('Piment',550),('Dattier',900),('Orge',350);

-- Module Irrigation
CREATE TABLE pump (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, model VARCHAR(60), power_w INT,
  mode ENUM('Auto','Manuel') DEFAULT 'Auto', status ENUM('Actif','Inactif') DEFAULT 'Actif',
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE irrigation_event (
  id INT AUTO_INCREMENT PRIMARY KEY, pump_id INT NOT NULL, plot_id INT NULL, started_at DATETIME NOT NULL,
  duration_min INT, volume_l INT, trigger_type ENUM('Auto','Manuel') DEFAULT 'Auto',
  FOREIGN KEY (pump_id) REFERENCES pump(id) ON DELETE CASCADE, FOREIGN KEY (plot_id) REFERENCES plot(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Module Irrigation (zones, programmations, réservoir, historique des opérations)
CREATE TABLE irrigation_zone (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, plot_id INT NULL, crop_id INT NULL,
  name VARCHAR(60) NOT NULL, area_m2 DECIMAL(10,2) NOT NULL,
  min_moisture TINYINT UNSIGNED NOT NULL DEFAULT 40, target_moisture TINYINT UNSIGNED NOT NULL DEFAULT 60, max_moisture TINYINT UNSIGNED NOT NULL DEFAULT 80,
  max_duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 60, soil_moisture TINYINT UNSIGNED NOT NULL DEFAULT 50,
  UNIQUE KEY uq_zone_farm_name (farm_id, name),
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (plot_id) REFERENCES plot(id) ON DELETE SET NULL, FOREIGN KEY (crop_id) REFERENCES crop(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE irrigation_schedule (
  id INT AUTO_INCREMENT PRIMARY KEY, zone_id INT NOT NULL, name VARCHAR(60) NOT NULL, start_time VARCHAR(5) NOT NULL, duration_min SMALLINT UNSIGNED NOT NULL,
  recurrence ENUM('Une fois','Quotidien','Hebdomadaire') NOT NULL DEFAULT 'Une fois', days VARCHAR(20) NULL, start_date DATE NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (zone_id) REFERENCES irrigation_zone(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE irrigation_tank (
  farm_id INT PRIMARY KEY, capacity_l INT NOT NULL DEFAULT 5000, level_l INT NOT NULL DEFAULT 5000, flow_l_min SMALLINT UNSIGNED NOT NULL DEFAULT 20, min_level_pct TINYINT UNSIGNED NOT NULL DEFAULT 20,
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE irrigation_operation (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, zone_id INT NULL, zone_name VARCHAR(60) NOT NULL, schedule_id INT NULL, user_id INT NULL,
  started_at DATETIME NOT NULL, ended_at DATETIME NULL, planned_min SMALLINT UNSIGNED NOT NULL, duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 0, volume_l INT NOT NULL DEFAULT 0,
  trigger_type ENUM('Manuel','Planifié') NOT NULL DEFAULT 'Manuel', status ENUM('En cours','Terminée','Arrêtée') NOT NULL DEFAULT 'En cours',
  moisture_before TINYINT UNSIGNED NOT NULL, moisture_after TINYINT UNSIGNED NULL,
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (zone_id) REFERENCES irrigation_zone(id) ON DELETE SET NULL,
  FOREIGN KEY (schedule_id) REFERENCES irrigation_schedule(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Module Marketplace
CREATE TABLE product (
  id INT AUTO_INCREMENT PRIMARY KEY, seller_id INT NOT NULL, name VARCHAR(80) NOT NULL,
  category VARCHAR(30) NOT NULL DEFAULT 'Autres', description VARCHAR(500) NULL,
  price_dt DECIMAL(8,3) NOT NULL, unit VARCHAR(10) NOT NULL DEFAULT 'kg', stock INT NOT NULL DEFAULT 0, image VARCHAR(60) NULL,
  status ENUM('Publié','Brouillon') NOT NULL DEFAULT 'Publié', created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES user(id)
) ENGINE=InnoDB;
CREATE TABLE shop_order (
  id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, buyer_id INT NOT NULL, quantity INT NOT NULL DEFAULT 1,
  unit_price_dt DECIMAL(8,3) NOT NULL DEFAULT 0,
  status ENUM('En attente','Confirmée','Livrée','Annulée') NOT NULL DEFAULT 'En attente', ordered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  ship_name VARCHAR(80), ship_phone VARCHAR(20), ship_address VARCHAR(160), ship_city VARCHAR(60), ship_region VARCHAR(40), ship_postal VARCHAR(10), ship_note VARCHAR(255),
  FOREIGN KEY (product_id) REFERENCES product(id) ON DELETE CASCADE, FOREIGN KEY (buyer_id) REFERENCES user(id)
) ENGINE=InnoDB;

-- Module Plantation
CREATE TABLE planting_plan (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, crop_id INT NOT NULL, season VARCHAR(30),
  start_date DATE, end_date DATE,
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (crop_id) REFERENCES crop(id)
) ENGINE=InnoDB;
CREATE TABLE plan_task (
  id INT AUTO_INCREMENT PRIMARY KEY, plan_id INT NOT NULL, title VARCHAR(120) NOT NULL, due_date DATE, done TINYINT(1) DEFAULT 0,
  FOREIGN KEY (plan_id) REFERENCES planting_plan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Module Formations : une formation contient plusieurs cours (leçons) ; les inscriptions, avis et questions sont liés à la formation.
CREATE TABLE formation (
  id INT AUTO_INCREMENT PRIMARY KEY, trainer_id INT NOT NULL, title VARCHAR(120) NOT NULL, description TEXT NULL,
  level ENUM('Débutant','Intermédiaire','Avancé') DEFAULT 'Débutant', duration_h INT,
  capacity SMALLINT UNSIGNED NOT NULL DEFAULT 30, status ENUM('Publié','Brouillon') NOT NULL DEFAULT 'Publié',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (trainer_id) REFERENCES user(id)
) ENGINE=InnoDB;
CREATE TABLE course (
  id INT AUTO_INCREMENT PRIMARY KEY, formation_id INT NOT NULL, title VARCHAR(120) NOT NULL,
  description TEXT NULL, article TEXT NULL, video_url VARCHAR(500) NULL,
  duration_h SMALLINT UNSIGNED NOT NULL DEFAULT 1, sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (formation_id) REFERENCES formation(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE course_link (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, url VARCHAR(2048) NOT NULL,
  FOREIGN KEY (course_id) REFERENCES course(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE enrollment (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, user_id INT NOT NULL,
  status ENUM('Inscrit','En cours','Terminé','Annulé') NOT NULL DEFAULT 'Inscrit', progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  completed_courses TEXT NULL, enrolled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (course_id, user_id),
  FOREIGN KEY (course_id) REFERENCES formation(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE course_review (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, user_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL, comment VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (course_id, user_id),
  FOREIGN KEY (course_id) REFERENCES formation(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE course_chat_message (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, farmer_id INT NOT NULL,
  sender_id INT NOT NULL, body TEXT NOT NULL, sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, read_at DATETIME NULL,
  FOREIGN KEY (course_id) REFERENCES formation(id) ON DELETE CASCADE,
  FOREIGN KEY (farmer_id) REFERENCES user(id) ON DELETE CASCADE, FOREIGN KEY (sender_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE training_search (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, label VARCHAR(80) NOT NULL,
  keyword VARCHAR(80) NOT NULL DEFAULT '', level VARCHAR(20) NULL, max_duration_h SMALLINT UNSIGNED NULL,
  only_open TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (user_id, label), FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Module Équipement
CREATE TABLE equipment (
  id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, name VARCHAR(80) NOT NULL, type VARCHAR(40),
  daily_rate_dt DECIMAL(8,3), status ENUM('Disponible','Loué','Maintenance') DEFAULT 'Disponible', photo VARCHAR(60) NULL,
  FOREIGN KEY (owner_id) REFERENCES user(id)
) ENGINE=InnoDB;
CREATE TABLE booking (
  id INT AUTO_INCREMENT PRIMARY KEY, equipment_id INT NOT NULL, renter_id INT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
  status ENUM('En attente','Confirmée','Terminée','Annulée') DEFAULT 'En attente',
  FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE, FOREIGN KEY (renter_id) REFERENCES user(id)
) ENGINE=InnoDB;

-- Module Partenaires
CREATE TABLE partner (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, type ENUM('Coopérative','Fournisseur','École','Institution','Autre') NOT NULL DEFAULT 'Autre',
  email VARCHAR(120) NOT NULL UNIQUE, phone VARCHAR(20), address VARCHAR(255), url VARCHAR(200), logo VARCHAR(60), description TEXT, advantages TEXT,
  status ENUM('Actif','Inactif') NOT NULL DEFAULT 'Actif',
  user_id INT NULL
) ENGINE=InnoDB;
CREATE TABLE partnership (
  id INT AUTO_INCREMENT PRIMARY KEY, partner_id INT NOT NULL, title VARCHAR(120) NOT NULL, description TEXT, start_date DATE NOT NULL, end_date DATE NOT NULL,
  budget_dt DECIMAL(11,3) NOT NULL DEFAULT 0, status ENUM('En préparation','En cours','Terminé') NOT NULL DEFAULT 'En préparation',
  FOREIGN KEY (partner_id) REFERENCES partner(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE partner_request (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, type VARCHAR(60) NOT NULL DEFAULT 'Autre', email VARCHAR(120) NOT NULL, phone VARCHAR(20), address VARCHAR(255),
  url VARCHAR(200), message TEXT, status ENUM('En attente','Approuvée','Refusée') NOT NULL DEFAULT 'En attente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, reviewed_at DATETIME NULL
) ENGINE=InnoDB;

-- Formulaire de contact (Front Office)
CREATE TABLE contact_message (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80), email VARCHAR(120), subject VARCHAR(120), message TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Administrateur par défaut (mot de passe stocké haché ; tout autre compte créé par inscription = Agriculteur)
INSERT INTO user (role_id, name, email, password_hash)
VALUES (3, 'Ahmed Hech', 'hechahmed5@gmail.com', '$2y$10$pEva5Xv7zkXsy7ZTGqr3ceYl9C38nE7ZKTIu0.GCwuVQLUZQYgRCi');
