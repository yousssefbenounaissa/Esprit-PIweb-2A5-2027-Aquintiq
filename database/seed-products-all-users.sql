-- Donne 2 produits à vendre à CHAQUE compte utilisateur (relançable sans doublon : un produit n'est ajouté que s'il n'existe pas déjà pour ce compte).
INSERT INTO product (seller_id, name, category, description, price_dt, unit, stock, status)
SELECT u.id, t.name, t.category, t.description, t.price_dt, t.unit, t.stock, 'Publié'
FROM user u
CROSS JOIN (
  SELECT 'Tomates fraîches' AS name, 'Légumes' AS category, 'Tomates de saison, cueillies du matin.' AS description, 1.800 AS price_dt, 'kg' AS unit, 100 AS stock
  UNION ALL
  SELECT 'Huile d’olive vierge', 'Huiles', 'Première pression à froid, bouteille de 1 L.', 28.000, 'L', 40
) t
WHERE NOT EXISTS (SELECT 1 FROM product p WHERE p.seller_id = u.id AND p.name = t.name);
