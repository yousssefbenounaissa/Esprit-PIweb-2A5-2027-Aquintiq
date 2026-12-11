<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ProductController.php';

/** Panier d'achat : il est gardé en session ($_SESSION['cart'] = [id du produit => quantité]), pas dans la base. Les commandes ne sont créées qu'à la validation (OrderController::placeOrder). */
class CartController extends Controller {

    /** Ajoute (ou augmente) un produit. Renvoie un message d'erreur ou null. $me : compte connecté ou null. */
    public function add(int $productId, int $quantity, ?array $me): ?string {
        $p = (new ProductController())->getProductById($productId);
        if (!$p || $p['status'] !== 'Publié')                       return 'Ce produit n’est plus disponible.';
        if ($me && (int) $p['seller_id'] === (int) $me['id'])       return 'Vous ne pouvez pas acheter votre propre produit.';
        if ($quantity < 1 || $quantity > 100000)                    return 'Entrez une quantité valide.';
        if ((int) $p['stock'] <= 0)                                 return 'Ce produit est en rupture de stock.';
        $total = ($_SESSION['cart'][$productId] ?? 0) + $quantity;
        $_SESSION['cart'][$productId] = min($total, (int) $p['stock']);   // jamais plus que le stock
        return null;
    }

    /** Change la quantité d'une ligne (0 = retirer la ligne). */
    public function setQuantity(int $productId, int $quantity): void {
        if (!isset($_SESSION['cart'][$productId])) return;
        if ($quantity < 1) { unset($_SESSION['cart'][$productId]); return; }
        $p = (new ProductController())->getProductById($productId);
        $_SESSION['cart'][$productId] = $p ? min($quantity, max((int) $p['stock'], 1)) : $quantity;
    }

    public function remove(int $productId): void { unset($_SESSION['cart'][$productId]); }
    public function clear(): void { $_SESSION['cart'] = []; }

    /** Lignes du panier avec les infos produit (nom, prix, vendeur, stock…). Les produits supprimés ou masqués sont retirés du panier. */
    public function items(): array {
        $productC = new ProductController(); $rows = [];
        foreach (array_keys($_SESSION['cart'] ?? []) as $pid) {
            $p = $productC->getProductById((int) $pid);
            if (!$p || $p['status'] !== 'Publié') { unset($_SESSION['cart'][$pid]); continue; }
            $q = min((int) $_SESSION['cart'][$pid], max((int) $p['stock'], 0));
            $rows[] = $p + ['cart_qty' => $q, 'line_total' => $q * (float) $p['price_dt']];
        }
        return $rows;
    }
}
