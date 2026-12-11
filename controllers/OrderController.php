<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Order.php';

/** Accès à la table `shop_order` (PDO, requêtes préparées) + règles de stock. Les erreurs PDO remontent à la page, qui affiche un message. */
class OrderController extends Controller {

    public const REGIONS = ['Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'];
    private const SHIP_COLUMNS = ['ship_name' => 'VARCHAR(80)', 'ship_phone' => 'VARCHAR(20)', 'ship_address' => 'VARCHAR(160)', 'ship_city' => 'VARCHAR(60)', 'ship_region' => 'VARCHAR(40)', 'ship_postal' => 'VARCHAR(10)', 'ship_note' => 'VARCHAR(255)'];

    /** Auto-réparation : ajoute les colonnes de livraison si la base a été importée avant cette fonction (évite « Base de données indisponible »). */
    public function __construct() {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        $db = config::getConnexion();
        try { $db->query("SELECT `ship_name`, `ship_note` FROM `shop_order` LIMIT 1")->closeCursor(); }
        catch (PDOException $e) {
            foreach (self::SHIP_COLUMNS as $col => $type) { try { $db->exec("ALTER TABLE `shop_order` ADD COLUMN `$col` $type NULL"); } catch (PDOException $e2) { /* déjà là ou table absente */ } }
        }
    }

    public function addOrder(Order $order): int {
        $sql = "INSERT INTO `shop_order` (`product_id`, `buyer_id`, `quantity`, `unit_price_dt`, `status`) VALUES (:product_id, :buyer_id, :quantity, :unit_price_dt, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'product_id' => $order->getProductId(),
            'buyer_id' => $order->getBuyerId(),
            'quantity' => $order->getQuantity(),
            'unit_price_dt' => $order->getUnitPriceDt(),
            'status' => $order->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllOrders(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `shop_order` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Back Office : commandes avec produit, vendeur et acheteur. */
    public function getOrdersWithDetails(?int $buyerId = null): array {
        $sql = "SELECT o.*, p.name AS product_name, p.unit, s.name AS seller_name, b.name AS buyer_name
                FROM `shop_order` o JOIN `product` p ON p.id = o.product_id JOIN `user` s ON s.id = p.seller_id JOIN `user` b ON b.id = o.buyer_id"
             . ($buyerId !== null ? " WHERE o.buyer_id = :buyer" : "") . " ORDER BY o.id DESC";
        $query = config::getConnexion()->prepare($sql);
        $query->execute($buyerId !== null ? ['buyer' => $buyerId] : []);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderById(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `shop_order` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateOrder(Order $order, int $id): void {
        $sql = "UPDATE `shop_order` SET `product_id` = :product_id, `buyer_id` = :buyer_id, `quantity` = :quantity, `unit_price_dt` = :unit_price_dt, `status` = :status WHERE id = :id";
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $id, 'product_id' => $order->getProductId(), 'buyer_id' => $order->getBuyerId(), 'quantity' => $order->getQuantity(), 'unit_price_dt' => $order->getUnitPriceDt(), 'status' => $order->getStatus()]);
    }

    public function deleteOrder(int $id): void {
        $query = config::getConnexion()->prepare("DELETE FROM `shop_order` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    // ---------- Règles métier : stock ----------

    /** Enregistre la commande ET retire la quantité du stock, dans une seule transaction. Renvoie '' si tout va bien, sinon le message d'erreur. */
    public function placeOrder(int $productId, int $buyerId, int $quantity, array $delivery = [], int &$orderId = 0): string {
        if ($quantity < 1 || $quantity > 100000) return 'Entrez une quantité valide.';
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $query = $db->prepare("SELECT seller_id, price_dt, stock, unit, status FROM `product` WHERE id = :id");
            $query->execute(['id' => $productId]);
            $p = $query->fetch(PDO::FETCH_ASSOC);
            if (!$p || $p['status'] !== 'Publié')   { $db->rollBack(); return 'Ce produit n’est plus disponible.'; }
            if ((int) $p['seller_id'] === $buyerId) { $db->rollBack(); return 'Un vendeur ne peut pas acheter son propre produit.'; }
            // Retrait atomique : la condition « stock >= quantité » est dans l'UPDATE, donc deux commandes en même temps ne dépassent jamais le stock.
            $upd = $db->prepare("UPDATE `product` SET stock = stock - :q WHERE id = :id AND stock >= :q2");
            $upd->execute(['q' => $quantity, 'id' => $productId, 'q2' => $quantity]);
            if ($upd->rowCount() !== 1)             { $db->rollBack(); return 'Stock insuffisant : il reste ' . (int) $p['stock'] . ' ' . $p['unit'] . '.'; }
            $orderId = $this->addOrder(new Order($productId, $buyerId, $quantity, 'En attente', (float) $p['price_dt']));
            if ($delivery) $this->setDelivery($orderId, $delivery);
            $db->commit();
            return '';
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /** Change le statut d'une commande ; une annulation remet la quantité en stock (et inversement). Renvoie un message d'erreur ou null. */
    public function setStatus(int $id, string $status): ?string {
        if (!in_array($status, Order::STATUSES, true)) return 'Statut invalide.';
        $db = config::getConnexion();
        $db->beginTransaction();
        try {
            $order = $this->getOrderById($id);
            if (!$order) { $db->rollBack(); return 'Commande introuvable.'; }
            if ($status === 'Annulée' && $order['status'] !== 'Annulée') {
                $db->prepare("UPDATE `product` SET stock = stock + :q WHERE id = :p")->execute(['q' => $order['quantity'], 'p' => $order['product_id']]);
            } elseif ($order['status'] === 'Annulée' && $status !== 'Annulée') {
                $upd = $db->prepare("UPDATE `product` SET stock = stock - :q WHERE id = :p AND stock >= :q2");
                $upd->execute(['q' => $order['quantity'], 'p' => $order['product_id'], 'q2' => $order['quantity']]);
                if ($upd->rowCount() !== 1) { $db->rollBack(); return 'Stock insuffisant pour réactiver cette commande.'; }
            }
            $db->prepare("UPDATE `shop_order` SET status = :status WHERE id = :id")->execute(['status' => $status, 'id' => $id]);
            $db->commit();
            return null;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    // ---------- Coordonnées de livraison + e-mail de confirmation ----------
    public function setDelivery(int $orderId, array $d): void {
        $sql = "UPDATE `shop_order` SET ship_name = :n, ship_phone = :p, ship_address = :a, ship_city = :c, ship_region = :r, ship_postal = :z, ship_note = :note WHERE id = :id";
        config::getConnexion()->prepare($sql)->execute(['n' => $d['name'], 'p' => $d['phone'], 'a' => $d['address'], 'c' => $d['city'], 'r' => $d['region'], 'z' => $d['postal'], 'note' => $d['note'] !== '' ? $d['note'] : null, 'id' => $orderId]);
    }

    public function cleanDelivery(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        return ['name' => $g('name'), 'email' => $g('email'), 'phone' => $g('phone'), 'address' => $g('address'), 'city' => $g('city'), 'region' => $g('region'), 'postal' => $g('postal'), 'note' => $g('note')];
    }

    /** Validation PHP (identique au JavaScript de la page). Renvoie [champ => message]. */
    public function validateDelivery(array $d): array {
        $e = [];
        $len = fn(string $s) => mb_strlen($s);
        if ($len($d['name']) < 2 || $len($d['name']) > 80) $e['name'] = 'Nom complet : 2 à 80 caractères.';
        elseif (!preg_match("/^[\p{L} .'’-]+$/u", $d['name'])) $e['name'] = 'Nom complet : lettres uniquement.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || $len($d['email']) > 120) $e['email'] = 'Adresse e-mail invalide.';
        if (!preg_match('/^(?:\+?216[\s.-]?)?\d{2}[\s.-]?\d{3}[\s.-]?\d{3}$/', $d['phone'])) $e['phone'] = 'Téléphone invalide (8 chiffres, ex. 22 123 456 ou +216 22 123 456).';
        if ($len($d['address']) < 5 || $len($d['address']) > 160) $e['address'] = 'Adresse : 5 à 160 caractères.';
        if ($len($d['city']) < 2 || $len($d['city']) > 60) $e['city'] = 'Ville : 2 à 60 caractères.';
        elseif (!preg_match("/^[\p{L}\p{N} .'’-]+$/u", $d['city'])) $e['city'] = 'Ville : caractères non autorisés.';
        if (!in_array($d['region'], self::REGIONS, true)) $e['region'] = 'Choisissez un gouvernorat dans la liste.';
        if (!preg_match('/^\d{4}$/', $d['postal'])) $e['postal'] = 'Code postal : 4 chiffres.';
        if ($len($d['note']) > 255) $e['note'] = 'Note : 255 caractères maximum.';
        return $e;
    }

    /** Envoie l'e-mail de confirmation. $lines : lignes [id, name, quantity, unit, unit_price_dt]. Renvoie vrai si l'e-mail est vraiment parti. */
    public function sendConfirmation(string $buyerName, array $d, array $lines): bool {
        $total = 0.0; $rows = '';
        foreach ($lines as $l) {
            $sub = $l['quantity'] * (float) $l['unit_price_dt']; $total += $sub;
            $rows .= sprintf("  #%d  %s  -  %s %s x %s = %s\n", $l['id'], $l['name'], qty($l['quantity']), $l['unit'], dt($l['unit_price_dt']), dt($sub));
        }
        $body = "Bonjour " . $buyerName . ",\n\nMerci pour votre commande sur " . APP_NAME . " ! Elle est enregistrée (statut : En attente de confirmation par le vendeur).\n\n"
              . "VOTRE COMMANDE\n" . $rows . "\nTotal : " . dt($total) . "\n\n"
              . "LIVRAISON\n  " . $d['name'] . "\n  " . $d['address'] . "\n  " . $d['postal'] . ' ' . $d['city'] . ' (' . $d['region'] . ")\n  Tél. : " . $d['phone'] . "\n"
              . ($d['note'] !== '' ? "  Note : " . $d['note'] . "\n" : '')
              . "\nVous pouvez suivre vos commandes dans Marketplace > Mes commandes :\n" . absoluteUrl('marketplace-mine') . "\n\nL'équipe " . APP_NAME;
        return sendMail($d['email'], 'Confirmation de votre commande ' . APP_NAME . ' (' . count($lines) . ' article' . (count($lines) > 1 ? 's' : '') . ')', $body);
    }
}
