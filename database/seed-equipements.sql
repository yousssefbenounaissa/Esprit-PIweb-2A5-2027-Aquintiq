-- Données de démonstration du module Partage d'équipements (à importer APRÈS schema.sql et seed-marketplace.sql, qui crée les comptes de démo).
-- On peut le relancer sans danger : un équipement n'est ajouté que s'il n'existe pas déjà pour ce propriétaire.
INSERT INTO equipment (owner_id, name, type, daily_rate_dt, status)
SELECT u.id, v.name, v.type, v.rate, v.status FROM (
SELECT 'ahmed.kbaier@demo.aquintiq.tn' AS email, 'Tracteur Massey Ferguson 290' AS name, 'Tracteur' AS type, 120.000 AS rate, 'Disponible' AS status
UNION ALL SELECT 'ahmed.kbaier@demo.aquintiq.tn', 'Pulvérisateur 600 L', 'Traitement', 35.000, 'Disponible'
UNION ALL SELECT 'youssef.benounaissa@demo.aquintiq.tn', 'Pompe d’irrigation diesel', 'Irrigation', 45.500, 'Disponible'
UNION ALL SELECT 'youssef.benounaissa@demo.aquintiq.tn', 'Charrue à disques', 'Labour', 60.000, 'Maintenance'
UNION ALL SELECT 'haidar.fouchali@demo.aquintiq.tn', 'Moissonneuse-batteuse', 'Récolte', 300.000, 'Disponible'
UNION ALL SELECT 'hedi.aoun@demo.aquintiq.tn', 'Remorque agricole 3 t', 'Transport', 25.000, 'Disponible'
) v JOIN user u ON u.email = v.email
WHERE NOT EXISTS (SELECT 1 FROM equipment e WHERE e.owner_id = u.id AND e.name = v.name);

-- Quelques réservations de démonstration (dates relatives à aujourd'hui)
INSERT INTO booking (equipment_id, renter_id, start_date, end_date, status)
SELECT e.id, r.id, DATE_ADD(CURDATE(), INTERVAL v.d1 DAY), DATE_ADD(CURDATE(), INTERVAL v.d2 DAY), v.status FROM (
SELECT 'Tracteur Massey Ferguson 290' AS ename, 'aziz.barbar@demo.aquintiq.tn' AS renter, 3 AS d1, 5 AS d2, 'Confirmée' AS status
UNION ALL SELECT 'Tracteur Massey Ferguson 290', 'hedi.aoun@demo.aquintiq.tn', 8, 9, 'En attente'
UNION ALL SELECT 'Pompe d’irrigation diesel', 'aziz.barbar@demo.aquintiq.tn', 1, 4, 'En attente'
UNION ALL SELECT 'Moissonneuse-batteuse', 'ahmed.kbaier@demo.aquintiq.tn', -12, -10, 'Terminée'
) v JOIN equipment e ON e.name = v.ename JOIN user r ON r.email = v.renter
WHERE NOT EXISTS (SELECT 1 FROM booking b WHERE b.equipment_id = e.id AND b.renter_id = r.id AND b.status = v.status);
