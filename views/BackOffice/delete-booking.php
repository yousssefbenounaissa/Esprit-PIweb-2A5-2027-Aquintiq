<?php
// Suppression d'une réservation, en POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $c = new BookingController();
            $b = $c->getBookingById((int) ($_POST['id'] ?? 0));
            if (!$b) flash('err', 'Réservation introuvable.');
            else { $c->deleteBooking((int) $b['id']); flash('ok', 'Réservation supprimée.'); }
        } catch (PDOException $e) { flash('err', 'Suppression impossible (base de données).'); }
    }
}
redirect('admin-equipment');
