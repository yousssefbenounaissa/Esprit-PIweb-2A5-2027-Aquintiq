<?php
// Suppression d'une ferme (comme delete-activite.php chez le prof), en POST + jeton CSRF. Refusée tant que la ferme contient des parcelles.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $farmC = new FarmController();
            $farm  = $farmC->getFarmById((int) ($_POST['id'] ?? 0));
            if (!$farm)                                            flash('err', 'Ferme introuvable.');
            elseif ($msg = $farmC->deleteError((int) $farm['id'])) flash('err', $msg);
            else { $farmC->deleteFarm((int) $farm['id']); flash('ok', 'Ferme « ' . $farm['name'] . ' » supprimée.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible : cette ferme est liée à d’autres données (pompes, plans de plantation…).');
        }
    }
}
redirect('admin-farms');
