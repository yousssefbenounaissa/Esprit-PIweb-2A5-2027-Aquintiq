<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Product.php';

/** Accès à la table `product` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class ProductController extends Controller {

    public function addProduct(Product $product): int {
        $sql = "INSERT INTO `product` (`seller_id`, `name`, `price_dt`, `stock`, `status`) VALUES (:seller_id, :name, :price_dt, :stock, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'seller_id' => $product->getSellerId(),
            'name' => $product->getName(),
            'price_dt' => $product->getPriceDt(),
            'stock' => $product->getStock(),
            'status' => $product->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllProducts(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `product` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `product` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateProduct(Product $product, int $id): void {
        $sql = "UPDATE `product` SET `seller_id` = :seller_id, `name` = :name, `price_dt` = :price_dt, `stock` = :stock, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'seller_id' => $product->getSellerId(),
            'name' => $product->getName(),
            'price_dt' => $product->getPriceDt(),
            'stock' => $product->getStock(),
            'status' => $product->getStatus()
        ]);
    }

    public function deleteProduct(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `product` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
