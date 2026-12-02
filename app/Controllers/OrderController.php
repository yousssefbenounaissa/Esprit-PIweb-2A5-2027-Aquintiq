<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Order.php';

/** Accès à la table `shop_order` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class OrderController extends Controller {

    public function addOrder(Order $order): int {
        $sql = "INSERT INTO `shop_order` (`product_id`, `buyer_id`, `quantity`, `status`) VALUES (:product_id, :buyer_id, :quantity, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'product_id' => $order->getProductId(),
            'buyer_id' => $order->getBuyerId(),
            'quantity' => $order->getQuantity(),
            'status' => $order->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllOrders(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `shop_order` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `shop_order` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateOrder(Order $order, int $id): void {
        $sql = "UPDATE `shop_order` SET `product_id` = :product_id, `buyer_id` = :buyer_id, `quantity` = :quantity, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'product_id' => $order->getProductId(),
            'buyer_id' => $order->getBuyerId(),
            'quantity' => $order->getQuantity(),
            'status' => $order->getStatus()
        ]);
    }

    public function deleteOrder(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `shop_order` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
