<?php
// Met à jour les quantités, retire une ligne ou vide le panier. POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $cartC = new CartController();
            if (isset($_POST['remove'])) { $cartC->remove((int) $_POST['remove']); flash('ok', 'Produit retiré du panier.'); }
            elseif (($_POST['action'] ?? '') === 'clear') { $cartC->clear(); flash('ok', 'Panier vidé.'); }
            else {
                foreach ((array) ($_POST['qty'] ?? []) as $pid => $q) $cartC->setQuantity((int) $pid, (int) $q);
                flash('ok', 'Panier mis à jour.');
            }
        } catch (PDOException $e) {
            flash('err', 'Base de données indisponible.');
        }
    }
}
redirect('cart');
