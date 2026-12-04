<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Product.php';

class ProductController {

    // Requête de base : le produit + le nom et le téléphone de son vendeur
    private const SELECT = "SELECT p.*, CONCAT(s.first_name, ' ', s.last_name) AS seller_name, s.phone AS seller_phone
                            FROM market_product p JOIN seller s ON p.seller_id = s.id";

    public function addProduct(Product $product) {
        $sql = "INSERT INTO market_product (seller_id, name, category, description, price_dt, unit, stock, status)
                VALUES (:seller_id, :name, :category, :description, :price, :unit, :stock, :status)";

        $db = config::getConnexion();

        try {
            $query = $db->prepare($sql);
            $query->execute([
                'seller_id' => $product->getSellerId(),
                'name' => $product->getName(),
                'category' => $product->getCategory(),
                'description' => $product->getDescription(),
                'price' => $product->getPrice(),
                'unit' => $product->getUnit(),
                'stock' => $product->getStock(),
                'status' => $product->getStatus()
            ]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }

    // Back Office : tous les produits
    public function getAllProducts(): array {
        $sql = self::SELECT . " ORDER BY p.id DESC";
        $db = config::getConnexion();

        try {
            $query = $db->query($sql);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // Front Office : produits publiés, avec recherche / filtres / tri ($f : q, category, min, max, in_stock, sort)
    public function getPublishedProducts(array $f = []): array {
        $sql = self::SELECT . " WHERE p.status = 'Publié'";
        $args = [];

        if (!empty($f['q'])) {
            $sql .= " AND (p.name LIKE :q1 OR CONCAT(s.first_name, ' ', s.last_name) LIKE :q2)";
            $args['q1'] = $args['q2'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['category'])) { $sql .= " AND p.category = :category"; $args['category'] = $f['category']; }
        if (($f['min'] ?? '') !== '') { $sql .= " AND p.price_dt >= :min"; $args['min'] = $f['min']; }
        if (($f['max'] ?? '') !== '') { $sql .= " AND p.price_dt <= :max"; $args['max'] = $f['max']; }
        if (!empty($f['in_stock']))   { $sql .= " AND p.stock > 0"; }

        $sorts = ['recent' => 'p.id DESC', 'price_asc' => 'p.price_dt ASC', 'price_desc' => 'p.price_dt DESC',
                  'name' => 'p.name ASC', 'stock' => 'p.stock DESC'];
        $sql .= " ORDER BY " . ($sorts[$f['sort'] ?? ''] ?? $sorts['recent']);

        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($args);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getProductById(int $id) {
        $sql = self::SELECT . " WHERE p.id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return null;
        }
    }

    // Tous les produits d'un vendeur (publiés ou non) : page « Mes produits »
    public function getProductsBySeller(int $sellerId): array {
        $sql = self::SELECT . " WHERE p.seller_id = :seller_id ORDER BY p.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['seller_id' => $sellerId]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // Autres produits publiés du même vendeur
    public function getOtherProducts(int $sellerId, int $exceptId): array {
        $sql = self::SELECT . " WHERE p.seller_id = :seller_id AND p.id <> :id AND p.status = 'Publié' ORDER BY p.id DESC LIMIT 4";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['seller_id' => $sellerId, 'id' => $exceptId]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // [catégorie => nombre de produits publiés]
    public function getCategoryCounts(): array {
        $sql = "SELECT category, COUNT(*) AS n FROM market_product WHERE status = 'Publié' GROUP BY category";
        $db = config::getConnexion();
        try {
            return array_column($db->query($sql)->fetchAll(PDO::FETCH_ASSOC), 'n', 'category');
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function updateProduct(Product $product, int $id) {
        $sql = "UPDATE market_product SET seller_id = :seller_id, name = :name, category = :category, description = :description,
                price_dt = :price, unit = :unit, stock = :stock, status = :status WHERE id = :id";

        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'seller_id' => $product->getSellerId(),
                'name' => $product->getName(),
                'category' => $product->getCategory(),
                'description' => $product->getDescription(),
                'price' => $product->getPrice(),
                'unit' => $product->getUnit(),
                'stock' => $product->getStock(),
                'status' => $product->getStatus()
            ]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }

    // Publié <-> Brouillon
    public function toggleStatus(int $id) {
        $sql = "UPDATE market_product SET status = IF(status = 'Publié', 'Brouillon', 'Publié') WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }

    // Les commandes du produit sont supprimées avec lui (ON DELETE CASCADE)
    public function deleteProduct(int $id) {
        $sql = "DELETE FROM market_product WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }
}
?>
