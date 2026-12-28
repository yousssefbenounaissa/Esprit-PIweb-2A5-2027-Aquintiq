-- Module Irrigation (v43) : zones, programmations, opérations (historique) et réservoir.
-- À exécuter dans phpMyAdmin (base aquintiq sélectionnée -> onglet SQL) si votre base a été importée avant ce module.
-- Si une ANCIENNE table irrigation_zone / irrigation_schedule / irrigation_tank / irrigation_operation d'une autre structure existe, le site la renomme tout seul en *_old_… au premier affichage (aucune perte).
-- Relançable sans danger (CREATE TABLE IF NOT EXISTS). Le site crée aussi ces tables tout seul au premier affichage.

CREATE TABLE IF NOT EXISTS irrigation_zone (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, plot_id INT NULL, crop_id INT NULL,
  name VARCHAR(60) NOT NULL, area_m2 DECIMAL(10,2) NOT NULL,
  min_moisture TINYINT UNSIGNED NOT NULL DEFAULT 40, target_moisture TINYINT UNSIGNED NOT NULL DEFAULT 60, max_moisture TINYINT UNSIGNED NOT NULL DEFAULT 80,
  max_duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 60, soil_moisture TINYINT UNSIGNED NOT NULL DEFAULT 50,
  UNIQUE KEY uq_zone_farm_name (farm_id, name),
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (plot_id) REFERENCES plot(id) ON DELETE SET NULL, FOREIGN KEY (crop_id) REFERENCES crop(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS irrigation_schedule (
  id INT AUTO_INCREMENT PRIMARY KEY, zone_id INT NOT NULL, name VARCHAR(60) NOT NULL, start_time VARCHAR(5) NOT NULL, duration_min SMALLINT UNSIGNED NOT NULL,
  recurrence ENUM('Une fois','Quotidien','Hebdomadaire') NOT NULL DEFAULT 'Une fois', days VARCHAR(20) NULL, start_date DATE NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (zone_id) REFERENCES irrigation_zone(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS irrigation_tank (
  farm_id INT PRIMARY KEY, capacity_l INT NOT NULL DEFAULT 5000, level_l INT NOT NULL DEFAULT 5000, flow_l_min SMALLINT UNSIGNED NOT NULL DEFAULT 20, min_level_pct TINYINT UNSIGNED NOT NULL DEFAULT 20,
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS irrigation_operation (
  id INT AUTO_INCREMENT PRIMARY KEY, farm_id INT NOT NULL, zone_id INT NULL, zone_name VARCHAR(60) NOT NULL, schedule_id INT NULL, user_id INT NULL,
  started_at DATETIME NOT NULL, ended_at DATETIME NULL, planned_min SMALLINT UNSIGNED NOT NULL, duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 0, volume_l INT NOT NULL DEFAULT 0,
  trigger_type ENUM('Manuel','Planifié') NOT NULL DEFAULT 'Manuel', status ENUM('En cours','Terminée','Arrêtée') NOT NULL DEFAULT 'En cours',
  moisture_before TINYINT UNSIGNED NOT NULL, moisture_after TINYINT UNSIGNED NULL,
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (zone_id) REFERENCES irrigation_zone(id) ON DELETE SET NULL,
  FOREIGN KEY (schedule_id) REFERENCES irrigation_schedule(id) ON DELETE SET NULL
) ENGINE=InnoDB;
