-- Données de démonstration du module Formations (facultatif). Formateur = premier administrateur.
SET NAMES utf8mb4;
USE aquintiq;
INSERT INTO course (trainer_id, title, description, level, duration_h, capacity, status)
SELECT u.id, t.title, t.descr, t.lvl, t.h, t.cap, t.st FROM (SELECT id FROM user WHERE role_id = 3 ORDER BY id LIMIT 1) u
JOIN (
  SELECT 'Bases de l''irrigation goutte-à-goutte' AS title, 'Installer, régler et entretenir un réseau goutte-à-goutte solaire.' AS descr, 'Débutant' AS lvl, 3 AS h, 25 AS cap, 'Publié' AS st
  UNION ALL SELECT 'Calendrier de plantation', 'Choisir quoi planter et quand, selon la saison et la région.', 'Débutant', 2, 30, 'Publié'
  UNION ALL SELECT 'Capteurs d''humidité et automatisation', 'Lire un capteur de sol et déclencher la pompe automatiquement.', 'Intermédiaire', 6, 15, 'Publié'
  UNION ALL SELECT 'Gestion de l''énergie solaire (brouillon)', 'Dimensionner panneau et batterie pour une pompe.', 'Avancé', 8, 12, 'Brouillon'
  UNION ALL SELECT 'Entretien d''un réseau goutte-à-goutte', 'Repérer les fuites, nettoyer les filtres et remplacer un goutteur bouché.', 'Intermédiaire', 4, 20, 'Publié'
  UNION ALL SELECT 'Irrigation d''appoint en période sèche', 'Décider quand arroser plus, sans vider la réserve du bassin.', 'Avancé', 5, 12, 'Publié'
  UNION ALL SELECT 'Associer les cultures au calendrier', 'Combiner deux cultures sur la même parcelle selon le calendrier de plantation.', 'Intermédiaire', 3, 20, 'Publié'
  UNION ALL SELECT 'Lire un capteur d''humidité', 'Comprendre un seuil d''humidité avant d''automatiser la pompe.', 'Débutant', 2, 25, 'Publié'
  UNION ALL SELECT 'Dimensionnement d''une pompe solaire', 'Choisir la puissance du panneau et de la pompe selon le débit voulu.', 'Avancé', 8, 10, 'Publié'
  UNION ALL SELECT 'Compost et fertilisation de la parcelle', 'Préparer un compost et l''apporter au bon moment du calendrier.', 'Débutant', 3, 30, 'Publié'
  UNION ALL SELECT 'Sécurité autour de la pompe et du bassin', 'Intervenir sans risque sur une pompe, un bassin et un réseau sous pression.', 'Intermédiaire', 2, 18, 'Publié'
  UNION ALL SELECT 'Maraîchage sous serre', 'Gérer chaleur, aération et arrosage dans une serre.', 'Intermédiaire', 6, 16, 'Brouillon'
  UNION ALL SELECT 'Taille des oliviers et des fruitiers', 'Tailler au bon moment pour garder un arbre productif.', 'Débutant', 4, 22, 'Publié'
  UNION ALL SELECT 'Suivi de la consommation d''eau', 'Noter les volumes pompés et repérer une surconsommation.', 'Avancé', 5, 14, 'Publié'
) t
WHERE NOT EXISTS (SELECT 1 FROM course c WHERE c.title = t.title);
