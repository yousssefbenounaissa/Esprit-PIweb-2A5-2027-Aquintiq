-- Données de démonstration du Marketplace (à importer APRÈS schema.sql ; on peut le relancer sans danger).
-- Comptes de démo : mot de passe « Test1234! » (rôle Agriculteur). Ahmed Hech (hechahmed5@gmail.com) doit déjà exister.
INSERT IGNORE INTO user (role_id, name, email, password_hash) VALUES
(1,'Ahmed Kbaier','ahmed.kbaier@demo.aquintiq.tn','$2y$10$wonjO01I3NBacXp6bXqFmOYE9jH3qwo2DE38jhT4XHg7Z0rSc3/.u'),
(1,'Youssef Ben Ounaissa','youssef.benounaissa@demo.aquintiq.tn','$2y$10$wonjO01I3NBacXp6bXqFmOYE9jH3qwo2DE38jhT4XHg7Z0rSc3/.u'),
(1,'Haidar Fouchali','haidar.fouchali@demo.aquintiq.tn','$2y$10$wonjO01I3NBacXp6bXqFmOYE9jH3qwo2DE38jhT4XHg7Z0rSc3/.u'),
(1,'Hedi Aoun','hedi.aoun@demo.aquintiq.tn','$2y$10$wonjO01I3NBacXp6bXqFmOYE9jH3qwo2DE38jhT4XHg7Z0rSc3/.u'),
(1,'Aziz Barbar','aziz.barbar@demo.aquintiq.tn','$2y$10$wonjO01I3NBacXp6bXqFmOYE9jH3qwo2DE38jhT4XHg7Z0rSc3/.u'),
(1,'Mohamed Aziz Zayani','aziz.zayani@demo.aquintiq.tn','$2y$10$wonjO01I3NBacXp6bXqFmOYE9jH3qwo2DE38jhT4XHg7Z0rSc3/.u');

INSERT INTO product (seller_id, name, category, description, price_dt, unit, stock, status)
SELECT u.id, v.name, v.category, v.description, v.price, v.unit, v.stock, 'Publié' FROM (
SELECT 'hechahmed5@gmail.com' AS email, 'Tomates' AS name, 'Légumes' AS category, 'Tomates rouges de plein champ, cueillies du matin.' AS description, 1.8 AS price, 'kg' AS unit, 250 AS stock
UNION ALL
SELECT 'hechahmed5@gmail.com' AS email, 'Huile d’olive vierge' AS name, 'Huiles' AS category, 'Première pression à froid, bidon de 1 L.' AS description, 28.0 AS price, 'L' AS unit, 120 AS stock
UNION ALL
SELECT 'ahmed.kbaier@demo.aquintiq.tn' AS email, 'Bananes' AS name, 'Fruits' AS category, 'Bananes mûres à point.' AS description, 3.5 AS price, 'kg' AS unit, 180 AS stock
UNION ALL
SELECT 'ahmed.kbaier@demo.aquintiq.tn' AS email, 'Lait frais' AS name, 'Autres' AS category, 'Lait de vache, livré le jour même.' AS description, 1.6 AS price, 'L' AS unit, 90 AS stock
UNION ALL
SELECT 'youssef.benounaissa@demo.aquintiq.tn' AS email, 'Pommes de terre' AS name, 'Légumes' AS category, 'Pommes de terre idéales pour les frites et le four.' AS description, 1.2 AS price, 'kg' AS unit, 400 AS stock
UNION ALL
SELECT 'youssef.benounaissa@demo.aquintiq.tn' AS email, 'Oignons' AS name, 'Légumes' AS category, 'Oignons jaunes de garde.' AS description, 1.4 AS price, 'kg' AS unit, 220 AS stock
UNION ALL
SELECT 'haidar.fouchali@demo.aquintiq.tn' AS email, 'Pommes' AS name, 'Fruits' AS category, 'Pommes croquantes de la région de Zaghouan.' AS description, 4.2 AS price, 'kg' AS unit, 150 AS stock
UNION ALL
SELECT 'haidar.fouchali@demo.aquintiq.tn' AS email, 'Oranges' AS name, 'Fruits' AS category, 'Oranges Maltaises, très juteuses.' AS description, 2.6 AS price, 'kg' AS unit, 300 AS stock
UNION ALL
SELECT 'hedi.aoun@demo.aquintiq.tn' AS email, 'Dattes Deglet Nour' AS name, 'Dattes & fruits secs' AS category, 'Dattes de Tozeur, branchées.' AS description, 14.0 AS price, 'kg' AS unit, 80 AS stock
UNION ALL
SELECT 'hedi.aoun@demo.aquintiq.tn' AS email, 'Piments' AS name, 'Épices & herbes' AS category, 'Piments forts séchés au soleil.' AS description, 9.0 AS price, 'kg' AS unit, 40 AS stock
UNION ALL
SELECT 'aziz.barbar@demo.aquintiq.tn' AS email, 'Blé dur' AS name, 'Céréales' AS category, 'Blé dur propre, sac de 25 kg.' AS description, 1.1 AS price, 'kg' AS unit, 1000 AS stock
UNION ALL
SELECT 'aziz.barbar@demo.aquintiq.tn' AS email, 'Menthe fraîche' AS name, 'Épices & herbes' AS category, 'Bottes de menthe du jardin.' AS description, 0.8 AS price, 'botte' AS unit, 100 AS stock
UNION ALL
SELECT 'aziz.zayani@demo.aquintiq.tn' AS email, 'Fraises' AS name, 'Fruits' AS category, 'Fraises de Béni Khalled.' AS description, 6.5 AS price, 'kg' AS unit, 60 AS stock
UNION ALL
SELECT 'aziz.zayani@demo.aquintiq.tn' AS email, 'Miel de thym' AS name, 'Autres' AS category, 'Miel naturel, pot de 1 kg.' AS description, 35.0 AS price, 'kg' AS unit, 25 AS stock
) v JOIN user u ON u.email = v.email
WHERE NOT EXISTS (SELECT 1 FROM product x WHERE x.seller_id = u.id AND x.name = v.name);
