<?php
// Ajoute un produit au panier (le panier est gardé en session). POST + jeton CSRF, puis retour à la page d'où l'on vient.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CartController.php';

$back = (string) ($_POST['back'] ?? '');
// Retour uniquement vers une page du site (jamais vers une adresse externe)
$prefix = BASE_URL . '/views/FrontOffice/';
$target = (str_starts_with($back, $prefix) && !str_contains($back, "\n") && !str_contains($back, "\r")) ? $back : url('marketplace');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $pid = (int) ($_POST['id'] ?? 0);
            $msg = (new CartController())->add($pid, (int) ($_POST['quantity'] ?? 1), $_SESSION['user'] ?? null);
            if ($msg) flash('err', $msg);
            else { $p = (new ProductController())->getProductById($pid); flash('ok', '« ' . $p['name'] . ' » ajouté au panier.'); }
        } catch (PDOException $e) {
            flash('err', 'Base de données indisponible.');
        }
    }
}
header('Location: ' . $target);
exit;
