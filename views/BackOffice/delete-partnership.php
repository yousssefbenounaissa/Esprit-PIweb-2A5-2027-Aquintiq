<?php
// Suppression d'un partenariat, en POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnershipController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $c = new PartnershipController();
            $ps = $c->getPartnershipById((int) ($_POST['id'] ?? 0));
            if (!$ps) flash('err', 'Partenariat introuvable.');
            else { $c->deletePartnership((int) $ps['id']); flash('ok', 'Partenariat « ' . $ps['title'] . ' » supprimé.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible (base de données).');
        }
    }
}
redirect('admin-partners');
