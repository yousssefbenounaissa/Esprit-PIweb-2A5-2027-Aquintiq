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

    /** Données du reçu PDF : commande + produit + vendeur + acheteur. */
    public function getReceiptData(int $id): ?array {
        $q = config::getConnexion()->prepare("SELECT o.*, p.name AS product_name, p.unit, p.seller_id, s.name AS seller_name, b.name AS buyer_name, b.email AS buyer_email
            FROM `shop_order` o JOIN `product` p ON p.id = o.product_id JOIN `user` s ON s.id = p.seller_id JOIN `user` b ON b.id = o.buyer_id WHERE o.id = :id");
        $q->execute(['id' => $id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Génère le reçu PDF d'une commande (chaîne binaire). */
    public function buildReceiptPdf(array $o): string {
        require_once __DIR__ . '/../includes/pdf.php';
        $pdf = new SimplePdf(); $green = [0.18, 0.49, 0.2]; $grey = [0.4, 0.4, 0.4];
        $pdf->rect(0, 0, $pdf->w, 90, $green);
        $pdf->text(40, 48, APP_NAME, 24, true, [1, 1, 1]);
        $pdf->text(40, 68, 'Marketplace agricole', 10, false, [0.85, 0.95, 0.85]);
        $pdf->text($pdf->w - 40, 48, 'REÇU DE COMMANDE', 16, true, [1, 1, 1], 'r');
        $pdf->text($pdf->w - 40, 68, 'N° ' . str_pad((string) $o['id'], 6, '0', STR_PAD_LEFT), 11, false, [0.85, 0.95, 0.85], 'r');
        $y = 125;
        $pdf->text(40, $y, 'Date', 9, false, $grey);                    $pdf->text(40, $y + 14, date('d/m/Y H:i', strtotime((string) $o['ordered_at'])), 11, true);
        $pdf->text(200, $y, 'Statut', 9, false, $grey);                 $pdf->text(200, $y + 14, (string) $o['status'], 11, true);
        $pdf->text(340, $y, 'Vendeur', 9, false, $grey);                $pdf->text(340, $y + 14, (string) $o['seller_name'], 11, true);
        $y = 185;
        $pdf->text(40, $y, 'ACHETEUR', 9, true, $green);
        $pdf->text(40, $y + 16, (string) ($o['ship_name'] ?: $o['buyer_name']), 11, true);
        $pdf->text(40, $y + 31, (string) $o['buyer_email'], 10, false, $grey);
        $pdf->text(320, $y, 'LIVRAISON', 9, true, $green);
        $yy = $y + 16;
        if (!empty($o['ship_address'])) {
            $yy = $pdf->para(320, $yy, (string) $o['ship_address'], 235, 10, 13);
            $pdf->text(320, $yy, trim($o['ship_postal'] . ' ' . $o['ship_city']) . ($o['ship_region'] ? ' (' . $o['ship_region'] . ')' : ''), 10); $yy += 13;
            if (!empty($o['ship_phone'])) { $pdf->text(320, $yy, 'Tél. : ' . $o['ship_phone'], 10, false, $grey); $yy += 13; }
        } else { $pdf->text(320, $yy, 'Non renseignée', 10, false, $grey); }
        $y = 275;
        $pdf->rect(40, $y, $pdf->w - 80, 24, [0.93, 0.96, 0.93]);
        $pdf->text(48, $y + 16, 'Produit', 10, true);
        $pdf->text(330, $y + 16, 'Quantité', 10, true, [0.1, 0.1, 0.1], 'r');
        $pdf->text(440, $y + 16, 'Prix unitaire', 10, true, [0.1, 0.1, 0.1], 'r');
        $pdf->text($pdf->w - 48, $y + 16, 'Total', 10, true, [0.1, 0.1, 0.1], 'r');
        $y += 46; $total = (float) $o['quantity'] * (float) $o['unit_price_dt'];
        $pdf->text(48, $y, mb_strimwidth((string) $o['product_name'], 0, 46, '…'), 11);
        $pdf->text(330, $y, qty($o['quantity']) . ' ' . $o['unit'], 11, false, [0.1, 0.1, 0.1], 'r');
        $pdf->text(440, $y, dt($o['unit_price_dt']), 11, false, [0.1, 0.1, 0.1], 'r');
        $pdf->text($pdf->w - 48, $y, dt($total), 11, false, [0.1, 0.1, 0.1], 'r');
        $pdf->line(40, $y + 14, $pdf->w - 40);
        $y += 46;
        $pdf->rect(340, $y - 18, $pdf->w - 380, 34, $green);
        $pdf->text(352, $y + 4, 'TOTAL À PAYER', 11, true, [1, 1, 1]);
        $pdf->text($pdf->w - 52, $y + 4, dt($total), 13, true, [1, 1, 1], 'r');
        // Cachet et signature
        $blue = [0.1, 0.22, 0.55]; $sy = $y + 120;
        $pdf->text(48, $sy - 20, 'Cachet et signature', 9, true, $green);
        $pdf->line(40, $sy - 12, $pdf->w - 40, [0.85, 0.85, 0.85]);
        $pdf->stamp(420, $sy + 62, 64, $blue, 'AQUINTIQ', 'MARKETPLACE AGRICOLE', 'TUNISIE · ' . date('Y'), 'REÇU VALIDÉ');
        // signature manuscrite, centrée exactement sur le cachet
        $P = fn(float $x, float $y) => [420 + ($x - 400) * 0.8, $sy + 62 + 4 + ($y - 66) * 0.8];
        $seg = function (array $pts) use ($P): array { $o = []; foreach ($pts as $q) { [$a, $b] = $P($q[0], $q[1]); [$c, $d] = $P($q[2], $q[3]); [$e, $f] = $P($q[4], $q[5]); array_push($o, [$a, $b, $c, $d, $e, $f]); } return $o; };
        $pdf->path($P(330, 74), $seg([[342, 34, 352, 34, 358, 66], [362, 88, 370, 44, 380, 48], [392, 54, 384, 80, 398, 70], [410, 62, 416, 56, 426, 66], [438, 78, 452, 58, 470, 62]]), [0.05, 0.12, 0.4], 1.8);
        $pdf->path($P(336, 92), $seg([[380, 84, 430, 98, 478, 88]]), [0.05, 0.12, 0.4], 1.0);
        $pdf->text(420, $sy + 144, 'Le service Marketplace ' . APP_NAME, 9, false, $grey, 'c');
        if (!empty($o['ship_note'])) { $pdf->text(40, $y + 50, 'Note de livraison', 9, true, $green); $pdf->para(40, $y + 64, (string) $o['ship_note'], 400, 10, 13, $grey); }
        $pdf->line(40, 780, $pdf->w - 40);
        $pdf->text(40, 798, 'Reçu généré automatiquement par ' . APP_NAME . ' le ' . date('d/m/Y H:i') . '. Document informatif, sans valeur de facture fiscale.', 8, false, $grey);
        return $pdf->output();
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
            $rows .= sprintf("  #%d  %s  -  %s %s x %s = %s\n      Reçu PDF : %s\n", $l['id'], $l['name'], qty($l['quantity']), $l['unit'], dt($l['unit_price_dt']), dt($sub), absoluteUrl('order-receipt', ['id' => $l['id']]));
        }
        $body = "Bonjour " . $buyerName . ",\n\nMerci pour votre commande sur " . APP_NAME . " ! Elle est enregistrée (statut : En attente de confirmation par le vendeur).\n\n"
              . "VOTRE COMMANDE\n" . $rows . "\nTotal : " . dt($total) . "\n\n"
              . "LIVRAISON\n  " . $d['name'] . "\n  " . $d['address'] . "\n  " . $d['postal'] . ' ' . $d['city'] . ' (' . $d['region'] . ")\n  Tél. : " . $d['phone'] . "\n"
              . ($d['note'] !== '' ? "  Note : " . $d['note'] . "\n" : '')
              . "\nVous pouvez suivre vos commandes dans Marketplace > Mes commandes :\n" . absoluteUrl('marketplace-mine') . "\n\nL'équipe " . APP_NAME;
        return sendMail($d['email'], 'Confirmation de votre commande ' . APP_NAME . ' (' . count($lines) . ' article' . (count($lines) > 1 ? 's' : '') . ')', $body);
    }
}
