<?php
// Suppression d'un produit (et de ses commandes), en POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $productC = new ProductController();
            $p = $productC->getProductById((int) ($_POST['id'] ?? 0));
            if (!$p) flash('err', 'Produit introuvable.');
            else { $productC->deleteProduct((int) $p['id']); flash('ok', 'Produit « ' . $p['name'] . ' » supprimé.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible (base de données).');
        }
    }
}
redirect('admin-marketplace');
