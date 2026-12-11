-- Données de démonstration des formations et de leurs cours (facultatif).
-- Le formateur est le premier compte Administrateur. Peut être relancé sans créer de doublons.
SET NAMES utf8mb4;


INSERT INTO formation (trainer_id, title, description, level, duration_h, capacity, status)
SELECT u.id, t.title, t.description, t.level, t.duration_h, t.capacity, t.status
FROM (SELECT id FROM user WHERE role_id = 3 ORDER BY id LIMIT 1) u
JOIN (
  SELECT 'Irrigation goutte-à-goutte' AS title, 'Installer et entretenir un réseau économe en eau pour une petite exploitation.' AS description, 'Débutant' AS level, 8 AS duration_h, 25 AS capacity, 'Publié' AS status
  UNION ALL SELECT 'Calendrier des cultures', 'Planifier les semis et associer les cultures selon les saisons tunisiennes.', 'Débutant', 6, 30, 'Publié'
  UNION ALL SELECT 'Agriculture durable en Tunisie', 'Améliorer le sol et protéger les cultures avec des pratiques adaptées au climat local.', 'Intermédiaire', 9, 20, 'Publié'
  UNION ALL SELECT 'Énergie solaire agricole', 'Dimensionner et entretenir une installation solaire destinée au pompage.', 'Avancé', 10, 15, 'Publié'
  UNION ALL SELECT 'Maraîchage sous serre', 'Maîtriser la ventilation, l’irrigation et la protection des cultures sous serre.', 'Intermédiaire', 8, 18, 'Brouillon'
) t
WHERE NOT EXISTS (SELECT 1 FROM formation f WHERE f.title = t.title);

INSERT INTO course (formation_id, title, description, article, video_url, duration_h, sort_order)
SELECT f.id, t.title, t.description, t.article, NULL, t.duration_h, t.sort_order
FROM (
  SELECT 'Irrigation goutte-à-goutte' AS formation, 'Comprendre le réseau' AS title, 'Identifier les composants et lire un schéma simple.' AS description, 'Repérez la source d’eau, le filtre, le régulateur et les lignes de goutteurs avant de démarrer.' AS article, 2 AS duration_h, 1 AS sort_order
  UNION ALL SELECT 'Irrigation goutte-à-goutte', 'Installer les goutteurs', 'Placer les lignes selon la culture et le sol.', 'Une implantation régulière aide à distribuer l’eau près des racines. Vérifiez les raccords avant la première mise en pression.', 3, 2
  UNION ALL SELECT 'Irrigation goutte-à-goutte', 'Entretenir le système', 'Nettoyer les filtres et repérer les fuites.', 'Rincez les filtres, contrôlez les extrémités de ligne et remplacez les goutteurs bouchés.', 3, 3
  UNION ALL SELECT 'Calendrier des cultures', 'Lire le calendrier saisonnier', 'Relier températures et dates de semis.', 'Comparez les périodes de semis aux températures locales et au risque de gel ou de forte chaleur.', 2, 1
  UNION ALL SELECT 'Calendrier des cultures', 'Associer les cultures', 'Choisir des associations adaptées à la parcelle.', 'Tenez compte des besoins en eau, de la durée de culture et de la place disponible pour planifier les associations.', 2, 2
  UNION ALL SELECT 'Calendrier des cultures', 'Préparer la rotation', 'Alterner les familles de plantes.', 'La rotation aide à limiter l’épuisement du sol et la présence récurrente de certains ravageurs.', 2, 3
  UNION ALL SELECT 'Agriculture durable en Tunisie', 'Améliorer la matière organique', 'Apporter compost et résidus de culture au bon moment.', 'Un sol couvert et enrichi en matière organique retient mieux l’humidité et soutient la vie du sol.', 3, 1
  UNION ALL SELECT 'Agriculture durable en Tunisie', 'Protéger les sols contre l’érosion', 'Réduire le ruissellement sur les parcelles.', 'Adaptez les pratiques au relief : couverts végétaux, haies et travail du sol raisonné peuvent limiter les pertes.', 3, 2
  UNION ALL SELECT 'Agriculture durable en Tunisie', 'Observer les ravageurs', 'Surveiller les cultures avant toute intervention.', 'Inspectez régulièrement les feuilles et notez les foyers observés pour choisir une action ciblée.', 3, 3
  UNION ALL SELECT 'Énergie solaire agricole', 'Calculer les besoins de pompage', 'Estimer le débit et la hauteur manométrique.', 'La puissance nécessaire dépend du débit recherché, de la hauteur de pompage et des pertes dans les conduites.', 3, 1
  UNION ALL SELECT 'Énergie solaire agricole', 'Choisir panneaux et pompe', 'Comparer puissance, tension et conditions d’installation.', 'Vérifiez la compatibilité entre panneaux, contrôleur et pompe, puis prévoyez une pose sans ombrage.', 4, 2
  UNION ALL SELECT 'Énergie solaire agricole', 'Entretenir l’installation', 'Contrôler les câbles et nettoyer les panneaux.', 'Une inspection régulière des connexions et des panneaux aide à maintenir les performances.', 3, 3
  UNION ALL SELECT 'Maraîchage sous serre', 'Réguler la température', 'Aérer la serre selon les conditions météo.', 'L’ouverture des aérations réduit l’accumulation de chaleur et améliore le renouvellement de l’air.', 3, 1
  UNION ALL SELECT 'Maraîchage sous serre', 'Gérer l’irrigation', 'Adapter les apports à la culture et à la saison.', 'Suivez l’humidité du sol et évitez les apports excessifs qui favorisent les maladies.', 3, 2
  UNION ALL SELECT 'Maraîchage sous serre', 'Prévenir les maladies', 'Repérer tôt les symptômes sur les plants.', 'Retirez les parties atteintes et améliorez l’aération avant d’envisager un traitement.', 2, 3
) t
JOIN formation f ON f.title = t.formation
WHERE NOT EXISTS (SELECT 1 FROM course c WHERE c.formation_id = f.id AND c.title = t.title);