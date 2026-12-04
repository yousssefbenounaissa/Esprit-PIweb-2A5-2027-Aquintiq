<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Order.php';

class OrderController {

    // Enregistre la commande et retire la quantité du stock (une seule transaction).
    // Retourne '' si tout s'est bien passé, sinon le message d'erreur à afficher.
    public function addOrder(Order $order): string {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();

            $query = $db->prepare("SELECT seller_id, price_dt, stock, unit, status FROM market_product WHERE id = :id FOR UPDATE");
            $query->execute(['id' => $order->getProductId()]);
            $product = $query->fetch(PDO::FETCH_ASSOC);

            if (!$product || $product['status'] !== 'Publié') { $db->rollBack(); return 'Ce produit n’est plus disponible.'; }
            if ((int) $product['seller_id'] === $order->getBuyerId()) { $db->rollBack(); return 'Un vendeur ne peut pas acheter son propre produit.'; }
            if ($order->getQuantity() < 1) { $db->rollBack(); return 'Entrez une quantité valide.'; }
            if ($order->getQuantity() > (int) $product['stock']) { $db->rollBack(); return 'Stock insuffisant : il reste ' . (int) $product['stock'] . ' ' . $product['unit'] . '.'; }

            $db->prepare("UPDATE market_product SET stock = stock - :qty WHERE id = :id")
               ->execute(['qty' => $order->getQuantity(), 'id' => $order->getProductId()]);

            $db->prepare("INSERT INTO market_order (product_id, buyer_id, quantity, unit_price_dt, status, ordered_at)
                          VALUES (:product_id, :buyer_id, :quantity, :unit_price, :status, :ordered_at)")
               ->execute([
                   'product_id' => $order->getProductId(),
                   'buyer_id' => $order->getBuyerId(),
                   'quantity' => $order->getQuantity(),
                   'unit_price' => $product['price_dt'],
                   'status' => $order->getStatus(),
                   'ordered_at' => $order->getOrderDate()
               ]);

            $db->commit();
            return '';
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            return 'Error ' . $e->getMessage();
        }
    }

    public function getAllOrders(): array {
        $sql = "SELECT o.*, p.name AS product_name, p.unit,
                       CONCAT(s.first_name, ' ', s.last_name) AS seller_name,
                       CONCAT(b.first_name, ' ', b.last_name) AS buyer_name
                FROM market_order o
                JOIN market_product p ON o.product_id = p.id
                JOIN seller s ON p.seller_id = s.id
                JOIN seller b ON o.buyer_id = b.id
                ORDER BY o.id DESC";

        $db = config::getConnexion();
        try {
            $query = $db->query($sql);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // Change le statut ; une annulation remet la quantité en stock (et inversement)
    public function updateOrderStatus(int $id, string $status) {
        if (!in_array($status, Order::STATUSES, true)) return;
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $query = $db->prepare("SELECT product_id, quantity, status FROM market_order WHERE id = :id FOR UPDATE");
            $query->execute(['id' => $id]);
            $order = $query->fetch(PDO::FETCH_ASSOC);
            if (!$order) { $db->rollBack(); return; }

            if ($status === 'Annulée' && $order['status'] !== 'Annulée')
                $db->prepare("UPDATE market_product SET stock = stock + :q WHERE id = :p")->execute(['q' => $order['quantity'], 'p' => $order['product_id']]);
            if ($order['status'] === 'Annulée' && $status !== 'Annulée')
                $db->prepare("UPDATE market_product SET stock = GREATEST(stock - :q, 0) WHERE id = :p")->execute(['q' => $order['quantity'], 'p' => $order['product_id']]);

            $db->prepare("UPDATE market_order SET status = :status WHERE id = :id")->execute(['status' => $status, 'id' => $id]);
            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            echo 'Error ' . $e->getMessage();
        }
    }
}
?>
