-- Données de démonstration du module Plans de plantation (facultatif, peut être relancé sans doublons).
-- Crée 2 fermes de démo (propriétaire = premier compte Administrateur) puis 4 plans et 16 tâches. Les cultures viennent de schema.sql.
SET NAMES utf8mb4;

INSERT INTO crop (name, water_need_mm)
SELECT v.name, v.mm FROM (SELECT 'Tomate' AS name, 600 AS mm UNION ALL SELECT 'Olivier', 400 UNION ALL SELECT 'Blé', 450 UNION ALL SELECT 'Piment', 550) v
WHERE NOT EXISTS (SELECT 1 FROM crop c WHERE c.name = v.name);

INSERT INTO farm (owner_id, name, region, area_ha)
SELECT u.id, v.name, v.region, v.area FROM (SELECT id FROM user WHERE role_id = 3 ORDER BY id LIMIT 1) u
JOIN (SELECT 'Ferme Ben Salah' AS name, 'Kairouan' AS region, 12.50 AS area UNION ALL SELECT 'Domaine El Medina', 'Sidi Bouzid', 8.00) v
WHERE NOT EXISTS (SELECT 1 FROM farm f WHERE f.name = v.name);

INSERT INTO planting_plan (farm_id, crop_id, season, start_date, end_date)
SELECT f.id, c.id, t.season, t.start_date, t.end_date
FROM (
  SELECT 'Ferme Ben Salah' AS farm_name, 'Tomate' AS crop_name, 'Printemps' AS season, '2027-03-01' AS start_date, '2027-06-30' AS end_date
  UNION ALL SELECT 'Ferme Ben Salah', 'Olivier', 'Automne', '2027-09-15', '2027-12-15'
  UNION ALL SELECT 'Domaine El Medina', 'Blé', 'Hiver', '2027-11-01', '2028-03-31'
  UNION ALL SELECT 'Domaine El Medina', 'Piment', 'Été', '2027-06-01', '2027-09-30'
) t
JOIN farm f ON f.name = t.farm_name JOIN crop c ON c.name = t.crop_name
WHERE NOT EXISTS (SELECT 1 FROM planting_plan p WHERE p.farm_id = f.id AND p.crop_id = c.id AND p.start_date = t.start_date);

INSERT INTO plan_task (plan_id, title, due_date, done)
SELECT p.id, t.title, t.due_date, t.done
FROM (
  SELECT 'Ferme Ben Salah' AS farm_name, 'Tomate' AS crop_name, '2027-03-01' AS plan_start, 'Préparer le sol' AS title, '2027-03-10' AS due_date, 1 AS done
  UNION ALL SELECT 'Ferme Ben Salah', 'Tomate', '2027-03-01', 'Installer le goutte-à-goutte', '2027-03-20', 1
  UNION ALL SELECT 'Ferme Ben Salah', 'Tomate', '2027-03-01', 'Semer les plants', '2027-04-05', 0
  UNION ALL SELECT 'Ferme Ben Salah', 'Tomate', '2027-03-01', 'Premier désherbage', '2027-05-01', 0
  UNION ALL SELECT 'Ferme Ben Salah', 'Tomate', '2027-03-01', 'Récolte', '2027-06-20', 0
  UNION ALL SELECT 'Ferme Ben Salah', 'Olivier', '2027-09-15', 'Taille d’entretien', '2027-10-01', 0
  UNION ALL SELECT 'Ferme Ben Salah', 'Olivier', '2027-09-15', 'Fertilisation', '2027-10-20', 0
  UNION ALL SELECT 'Ferme Ben Salah', 'Olivier', '2027-09-15', 'Début de la récolte', '2027-11-15', 0
  UNION ALL SELECT 'Domaine El Medina', 'Blé', '2027-11-01', 'Labour du champ', '2027-11-10', 0
  UNION ALL SELECT 'Domaine El Medina', 'Blé', '2027-11-01', 'Semis', '2027-11-25', 0
  UNION ALL SELECT 'Domaine El Medina', 'Blé', '2027-11-01', 'Désherbage', '2028-01-15', 0
  UNION ALL SELECT 'Domaine El Medina', 'Blé', '2027-11-01', 'Contrôle avant la moisson', '2028-03-20', 0
  UNION ALL SELECT 'Domaine El Medina', 'Piment', '2027-06-01', 'Préparer les planches', '2027-06-05', 1
  UNION ALL SELECT 'Domaine El Medina', 'Piment', '2027-06-01', 'Repiquage', '2027-06-15', 1
  UNION ALL SELECT 'Domaine El Medina', 'Piment', '2027-06-01', 'Contrôle de l’irrigation', '2027-07-10', 0
  UNION ALL SELECT 'Domaine El Medina', 'Piment', '2027-06-01', 'Première récolte', '2027-08-20', 0
) t
JOIN farm f ON f.name = t.farm_name JOIN crop c ON c.name = t.crop_name
JOIN planting_plan p ON p.farm_id = f.id AND p.crop_id = c.id AND p.start_date = t.plan_start
WHERE NOT EXISTS (SELECT 1 FROM plan_task x WHERE x.plan_id = p.id AND x.title = t.title);
