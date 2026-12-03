-- Données de TEST pour le module Plans de plantation (à importer dans phpMyAdmin, une seule fois).
-- Les plans et les tâches ont besoin d'au moins une ferme et une culture.
-- owner_id = 1 : l'administrateur créé par schema.sql. Ne pas committer si l'équipe préfère ses propres données.
USE aquintiq;

INSERT INTO crop (name, water_need_mm) VALUES
  ('Tomate', 600), ('Olivier', 450), ('Blé', 400), ('Piment', 550);

INSERT INTO farm (owner_id, name, region, area_ha) VALUES
  (1, 'Ferme Ben Salah', 'Kairouan', 12.50),
  (1, 'Domaine El Medina', 'Sidi Bouzid', 8.00);
