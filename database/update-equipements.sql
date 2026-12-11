-- Module Partage d'équipements : à lancer UNE FOIS dans phpMyAdmin (onglet SQL, base aquintiq) si les tables `equipment` / `booking` n'existent pas encore.
-- Sans danger si elles existent déjà (CREATE TABLE IF NOT EXISTS).
CREATE TABLE IF NOT EXISTS equipment (
  id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, name VARCHAR(80) NOT NULL, type VARCHAR(40),
  daily_rate_dt DECIMAL(8,3), status ENUM('Disponible','Loué','Maintenance') DEFAULT 'Disponible', photo VARCHAR(60) NULL,
  FOREIGN KEY (owner_id) REFERENCES user(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS booking (
  id INT AUTO_INCREMENT PRIMARY KEY, equipment_id INT NOT NULL, renter_id INT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
  status ENUM('En attente','Confirmée','Terminée','Annulée') DEFAULT 'En attente',
  FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE, FOREIGN KEY (renter_id) REFERENCES user(id)
) ENGINE=InnoDB;

-- Si la table `equipment` existait déjà (sans photo), ajoute la colonne photo (le site le fait aussi tout seul au premier chargement) :
ALTER TABLE equipment ADD COLUMN IF NOT EXISTS photo VARCHAR(60) NULL;
