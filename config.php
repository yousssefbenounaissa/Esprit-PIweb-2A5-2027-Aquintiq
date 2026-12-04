<?php
// Configuration générale (à adapter) — ne pas committer de vrais mots de passe
const APP_NAME = 'AQUINTIQ';
// Chemin de base détecté automatiquement (/aquintiq-mvc sous XAMPP, vide avec php -S) : ne rien modifier
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/'));
const DB_HOST = 'localhost';
const DB_NAME = 'aquintiq';
const DB_USER = 'root';
const DB_PASS = '';

// Connexion PDO unique, utilisée par tous les controllers (même principe que la correction du prof)
class config {
    private static $pdo = null;

    public static function getConnexion() {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::setupMarketplace(self::$pdo);
            } catch (PDOException $e) {
                die('Erreur de connexion à la base de données : ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }

    // Crée les tables du Marketplace si elles n'existent pas et, si aucun vendeur n'est enregistré,
    // ajoute les 6 vendeurs de l'équipe avec leurs produits et commandes (même contenu que database/marketplace.sql).
    private static function setupMarketplace(PDO $db): void {
        try {
            $db->exec("CREATE TABLE IF NOT EXISTS seller (
                id INT AUTO_INCREMENT PRIMARY KEY, first_name VARCHAR(40) NOT NULL, last_name VARCHAR(40) NOT NULL, phone VARCHAR(20) NULL, user_id INT NULL
            ) ENGINE=InnoDB");
            $db->exec("CREATE TABLE IF NOT EXISTS market_product (
                id INT AUTO_INCREMENT PRIMARY KEY, seller_id INT NOT NULL, name VARCHAR(80) NOT NULL, category VARCHAR(30) NOT NULL,
                description VARCHAR(500) NULL, price_dt DECIMAL(8,3) NOT NULL, unit VARCHAR(10) NOT NULL DEFAULT 'kg', stock INT NOT NULL DEFAULT 0,
                status ENUM('Publié','Brouillon') NOT NULL DEFAULT 'Publié', created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (seller_id) REFERENCES seller(id) ON DELETE CASCADE
            ) ENGINE=InnoDB");
            $db->exec("CREATE TABLE IF NOT EXISTS market_order (
                id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, buyer_id INT NOT NULL, quantity INT NOT NULL DEFAULT 1,
                unit_price_dt DECIMAL(8,3) NOT NULL, status ENUM('En attente','Confirmée','Livrée','Annulée') NOT NULL DEFAULT 'En attente',
                ordered_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES market_product(id) ON DELETE CASCADE,
                FOREIGN KEY (buyer_id) REFERENCES seller(id) ON DELETE CASCADE
            ) ENGINE=InnoDB");

            // anciennes installations : ajoute la colonne qui relie un vendeur à un compte (table user)
            if ((int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'seller' AND COLUMN_NAME = 'user_id'")->fetchColumn() === 0)
                $db->exec("ALTER TABLE seller ADD COLUMN user_id INT NULL");

            if ((int) $db->query("SELECT COUNT(*) FROM seller")->fetchColumn() > 0) return;

            $db->exec(<<<'SQL'
INSERT INTO seller (id, first_name, last_name, phone) VALUES
(1, 'Youssef', 'Ben Ounaissa', '98 123 456'), (2, 'Ahmed', 'Hech', '97 234 567'), (3, 'Hedi', 'Aoun', '96 345 678'),
(4, 'Aziz', 'Barbar', '95 456 789'), (5, 'Aziz', 'Zayeni', '94 567 890'), (6, 'Haider', 'Foucheli', '93 678 901')
SQL);
            $db->exec(<<<'SQL'
INSERT INTO market_product (id, seller_id, name, category, description, price_dt, unit, stock) VALUES
(1, 1, 'Tomates bio', 'Légumes', 'Tomates rondes cultivées sans pesticides à Kairouan, récoltées le matin.', 2.500, 'kg', 120),
(2, 1, 'Piments verts', 'Légumes', 'Piments doux et forts mélangés, parfaits pour la chorba.', 3.200, 'kg', 45),
(3, 1, 'Pommes de terre', 'Légumes', 'Pommes de terre de Sidi Bouzid, idéales pour les frites.', 1.800, 'kg', 300),
(4, 1, 'Carottes', 'Légumes', 'Carottes croquantes lavées, calibre moyen.', 1.500, 'kg', 150),
(5, 2, 'Bananes', 'Fruits', 'Bananes mûries naturellement, douces et sucrées.', 4.800, 'kg', 80),
(6, 2, 'Oranges Maltaises', 'Fruits', 'Oranges du Cap Bon, très juteuses, pour jus ou à croquer.', 2.200, 'kg', 200),
(7, 2, 'Fraises', 'Fruits', 'Fraises de Béni Khalled, barquette de 1 kg.', 6.500, 'kg', 35),
(8, 3, 'Pastèques', 'Fruits', 'Pastèques sucrées de 5 à 8 kg pièce.', 7.000, 'pièce', 25),
(9, 3, 'Huile d''olive extra vierge', 'Huiles', 'Première pression à froid, domaine de Sfax, bouteille en verre.', 28.000, 'L', 40),
(10, 3, 'Olives noires', 'Huiles', 'Olives de table cueillies à la main, en saumure.', 9.500, 'kg', 60),
(11, 4, 'Dattes Deglet Nour', 'Dattes & fruits secs', 'Dattes branchées de Tozeur, calibre premium.', 18.000, 'kg', 60),
(12, 4, 'Amandes', 'Dattes & fruits secs', 'Amandes décortiquées de Sfax.', 32.000, 'kg', 20),
(13, 5, 'Blé dur', 'Céréales', 'Blé dur local pour semoule et couscous.', 1.300, 'kg', 500),
(14, 5, 'Miel de thym', 'Autres', 'Miel naturel non chauffé, pot de 1 kg.', 35.000, 'kg', 15),
(15, 6, 'Menthe fraîche', 'Épices & herbes', 'Bottes de menthe cueillies le jour même.', 0.800, 'botte', 100),
(16, 6, 'Harissa maison', 'Épices & herbes', 'Harissa artisanale au piment de Nabeul.', 12.000, 'kg', 30)
SQL);
            $db->exec(<<<'SQL'
INSERT INTO market_order (product_id, buyer_id, quantity, unit_price_dt, status, ordered_at) VALUES
(1, 2, 10, 2.500, 'Confirmée', '2026-11-28 10:15:00'), (5, 1, 5, 4.800, 'Livrée', '2026-11-25 16:40:00'),
(9, 5, 2, 28.000, 'En attente', '2026-12-02 09:05:00'), (11, 3, 3, 18.000, 'Confirmée', '2026-12-01 18:30:00'),
(6, 6, 20, 2.200, 'Livrée', '2026-11-20 11:00:00'), (14, 4, 1, 35.000, 'En attente', '2026-12-03 08:20:00'),
(15, 1, 10, 0.800, 'Livrée', '2026-11-27 14:10:00'), (7, 3, 4, 6.500, 'Annulée', '2026-11-22 17:45:00'),
(13, 2, 50, 1.300, 'Confirmée', '2026-11-30 12:00:00'), (16, 5, 2, 12.000, 'Livrée', '2026-11-18 10:30:00')
SQL);
        } catch (Exception $e) {
            // on ne bloque pas le site : l'erreur détaillée s'affichera dans la page qui lit les données
        }
    }
}
