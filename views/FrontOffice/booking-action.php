<?php
// Le locataire annule une réservation ou la supprime de son historique (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        $do = ($_POST['do'] ?? '') === 'delete' ? 'delete' : 'cancel';
        try {
            [$ok, $msg] = (new BookingController())->renterAction((int) $me['id'], (int) ($_POST['id'] ?? 0), $do);
            flash($ok ? 'ok' : 'err', $msg);
        } catch (PDOException $e) { flash('err', 'Action impossible : erreur de base de données.'); }
    }
}
redirect('equipment-bookings');
