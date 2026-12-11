<?php
// Suppression d'un équipement (et de son historique de réservations), en POST + jeton CSRF. Refusée s'il reste des réservations en cours.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $c = new EquipmentController();
            $eq = $c->getEquipmentById((int) ($_POST['id'] ?? 0));
            if (!$eq) flash('err', 'Équipement introuvable.');
            elseif ($msg = $c->deleteError((int) $eq['id'], BookingController::today())) flash('err', $msg);
            else { $c->deleteEquipment((int) $eq['id']); flash('ok', 'Équipement « ' . $eq['name'] . ' » supprimé.'); }
        } catch (PDOException $e) { flash('err', 'Suppression impossible (base de données).'); }
    }
}
redirect('admin-equipment');
