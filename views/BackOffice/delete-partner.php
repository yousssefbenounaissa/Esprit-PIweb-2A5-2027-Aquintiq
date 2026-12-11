<?php
// Suppression d'un partenaire (et de ses partenariats), en POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnerController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $c = new PartnerController();
            $p = $c->getPartnerById((int) ($_POST['id'] ?? 0));
            if (!$p) flash('err', 'Partenaire introuvable.');
            else { $c->deletePartner((int) $p['id']); flash('ok', 'Partenaire « ' . $p['name'] . ' » supprimé.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible (base de données).');
        }
    }
}
redirect('admin-partners');
