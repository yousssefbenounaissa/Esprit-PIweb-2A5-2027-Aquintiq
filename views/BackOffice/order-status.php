<?php
// Change le statut d'une commande (liste déroulante de la ligne), en POST + jeton CSRF. Une annulation remet la quantité en stock.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/OrderController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $msg = (new OrderController())->setStatus((int) ($_POST['order_id'] ?? 0), (string) ($_POST['status'] ?? ''));
            if ($msg) flash('err', $msg); else flash('ok', 'Statut de la commande modifié.');
        } catch (PDOException $e) {
            flash('err', 'Opération impossible (base de données).');
        }
    }
}
redirect('admin-marketplace');
