-- Données de démonstration du module Partenaires (à importer APRÈS schema.sql ou update-partenaires.sql ; relançable sans doublon).
INSERT IGNORE INTO partner (name, type, email, phone, address, url, description, advantages, status) VALUES
('Coopérative El Amal', 'Coopérative', 'contact@elamal.tn', '+216 71 000 111', 'Sidi Bouzid', 'https://example.org/elamal', 'Coopérative agricole de petits producteurs de tomates, piments et olives.', 'Achats groupés d’intrants
Formation des agriculteurs
Accès à des marchés locaux', 'Actif'),
('AgriFournitures Tunisie', 'Fournisseur', 'ventes@agrifournitures.tn', '+216 72 222 333', 'Nabeul', NULL, 'Fournisseur de pompes, tuyaux et capteurs d’humidité.', 'Remises sur le matériel d’irrigation
Livraison rapide', 'Actif'),
('ESPRIT School of Engineering', 'École', 'partenariat@esprit.tn', '+216 70 250 000', 'Ariana', 'https://esprit.tn', 'École d’ingénieurs partenaire du projet AQUINTIQ.', 'Stages et projets étudiants
Expertise technique', 'Actif'),
('Ministère de l’Agriculture (démo)', 'Institution', 'info@agriculture-demo.tn', NULL, 'Tunis', NULL, 'Exemple d’institution partenaire (désactivée).', NULL, 'Inactif');

INSERT INTO partnership (partner_id, title, description, start_date, end_date, budget_dt, status)
SELECT p.id, v.title, v.description, v.start_date, v.end_date, v.budget_dt, v.status FROM (
SELECT 'contact@elamal.tn' AS email, 'Achats groupés d’irrigation' AS title, 'Pompes solaires achetées en commun par les adhérents.' AS description, '2026-09-01' AS start_date, '2027-06-30' AS end_date, 18500.000 AS budget_dt, 'En cours' AS status
UNION ALL SELECT 'ventes@agrifournitures.tn', 'Fourniture de capteurs d’humidité', 'Capteurs pour les parcelles pilotes.', '2026-10-15', '2027-03-15', 6200.500, 'En préparation'
UNION ALL SELECT 'partenariat@esprit.tn', 'Projet intégré PIweb 2A5', 'Développement de la plateforme AQUINTIQ par des étudiants.', '2026-09-15', '2027-01-31', 0, 'En cours'
UNION ALL SELECT 'contact@elamal.tn', 'Formation à l’irrigation goutte-à-goutte', 'Session de formation pour 40 agriculteurs.', '2026-03-01', '2026-06-30', 2400.000, 'Terminé'
) v JOIN partner p ON p.email = v.email
WHERE NOT EXISTS (SELECT 1 FROM partnership x WHERE x.partner_id = p.id AND x.title = v.title);

INSERT INTO partner_request (name, type, email, phone, address, url, message, status)
SELECT 'Huilerie Les Oliviers', 'Fournisseur', 'huilerie@oliviers.tn', '+216 74 444 555', 'Sfax', NULL, 'Nous souhaitons vendre notre huile d’olive via le Marketplace AQUINTIQ.', 'En attente'
WHERE NOT EXISTS (SELECT 1 FROM partner_request WHERE email = 'huilerie@oliviers.tn');
