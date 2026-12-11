<?php
// Le propriétaire supprime un de ses équipements (POST + jeton CSRF). Refusé s'il reste des réservations en cours.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $c = new EquipmentController();
            $eq = $c->getEquipmentById((int) ($_POST['id'] ?? 0));
            if (!$eq || (int) $eq['owner_id'] !== (int) $me['id']) flash('err', 'Équipement introuvable.');
            elseif ($msg = $c->deleteError((int) $eq['id'], BookingController::today())) flash('err', $msg);
            else { $c->deleteEquipment((int) $eq['id']); flash('ok', 'Équipement « ' . $eq['name'] . ' » supprimé.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible : erreur de base de données.');
        }
    }
}
redirect('equipment-mine');
