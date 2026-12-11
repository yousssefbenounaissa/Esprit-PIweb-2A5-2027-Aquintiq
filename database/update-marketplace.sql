-- À exécuter UNE SEULE FOIS dans phpMyAdmin (onglet SQL, base « aquintiq ») si vous aviez déjà importé une ancienne version de schema.sql.
-- Ajoute au Marketplace : catégorie, description, unité, date de création, prix unitaire figé dans la commande.
ALTER TABLE product ADD COLUMN category VARCHAR(30) NOT NULL DEFAULT 'Autres' AFTER name;
ALTER TABLE product ADD COLUMN description VARCHAR(500) NULL AFTER category;
ALTER TABLE product ADD COLUMN unit VARCHAR(10) NOT NULL DEFAULT 'kg' AFTER price_dt;
ALTER TABLE product ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE product ADD COLUMN image VARCHAR(60) NULL AFTER stock;
ALTER TABLE shop_order ADD COLUMN unit_price_dt DECIMAL(8,3) NOT NULL DEFAULT 0 AFTER quantity;
-- Les commandes d'un produit supprimé sont supprimées avec lui
ALTER TABLE shop_order DROP FOREIGN KEY shop_order_ibfk_1;
ALTER TABLE shop_order ADD CONSTRAINT fk_order_product FOREIGN KEY (product_id) REFERENCES product(id) ON DELETE CASCADE;

-- Nouveau rôle « Acheteur » : compte qui peut seulement acheter dans le Marketplace (choisi à l'inscription)
INSERT INTO role (name) SELECT 'Acheteur' WHERE NOT EXISTS (SELECT 1 FROM role WHERE name = 'Acheteur');

-- Coordonnées de livraison saisies à la validation de la commande (le site les ajoute aussi tout seul au premier chargement)
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_name VARCHAR(80) NULL;
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_phone VARCHAR(20) NULL;
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_address VARCHAR(160) NULL;
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_city VARCHAR(60) NULL;
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_region VARCHAR(40) NULL;
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_postal VARCHAR(10) NULL;
ALTER TABLE shop_order ADD COLUMN IF NOT EXISTS ship_note VARCHAR(255) NULL;
