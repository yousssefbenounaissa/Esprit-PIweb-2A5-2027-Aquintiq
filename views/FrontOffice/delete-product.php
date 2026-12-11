<?php
// Suppression d'un de ses produits (comme delete-activite.php chez le prof), en POST + jeton CSRF : un simple lien ne peut pas supprimer.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $productC = new ProductController();
            $p = $productC->getProductById((int) ($_POST['id'] ?? 0));
            if (!$p || !$productC->canEdit($p, $me)) flash('err', 'Produit introuvable.');
            else { $productC->deleteProduct((int) $p['id']); flash('ok', 'Produit « ' . $p['name'] . ' » supprimé.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible (base de données).');
        }
    }
}
redirect('marketplace-mine');
