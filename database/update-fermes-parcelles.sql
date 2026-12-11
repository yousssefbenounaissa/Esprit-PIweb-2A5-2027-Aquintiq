-- À exécuter UNE SEULE FOIS dans phpMyAdmin (onglet SQL, base « aquintiq ») si vous aviez déjà importé une ancienne version de schema.sql.
-- Ajoute les caractéristiques des fermes et des parcelles. Une base créée avec le nouveau schema.sql n'en a pas besoin.
ALTER TABLE farm ADD COLUMN water_source ENUM('Puits','Forage','Réseau SONEDE','Barrage / oued','Eau de pluie') NULL AFTER area_ha;
ALTER TABLE farm ADD COLUMN description VARCHAR(255) NULL AFTER water_source;
-- Localisation de la ferme sur la carte de la Tunisie
ALTER TABLE farm ADD COLUMN latitude DECIMAL(9,6) NULL AFTER description;
ALTER TABLE farm ADD COLUMN longitude DECIMAL(9,6) NULL AFTER latitude;
ALTER TABLE plot ADD COLUMN soil_type ENUM('Argileux','Sableux','Limoneux','Calcaire','Mixte') NULL AFTER soil_moisture;
ALTER TABLE plot ADD COLUMN irrigation_type ENUM('Goutte-à-goutte','Aspersion','Gravitaire','Manuel') NULL AFTER soil_type;
ALTER TABLE plot ADD COLUMN ph DECIMAL(3,1) NULL AFTER irrigation_type;
ALTER TABLE plot ADD COLUMN planting_date DATE NULL AFTER ph;
ALTER TABLE plot ADD COLUMN notes VARCHAR(255) NULL AFTER planting_date;

-- Techniciens ajoutés par l'agriculteur (plusieurs par ferme)
CREATE TABLE IF NOT EXISTS farm_technician (
  farm_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (farm_id, user_id),
  FOREIGN KEY (farm_id) REFERENCES farm(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;
