<?php
// Le propriétaire confirme, refuse ou termine une demande (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        $do = in_array($_POST['do'] ?? '', ['confirm', 'refuse', 'finish'], true) ? $_POST['do'] : '';
        try {
            [$ok, $msg] = (new BookingController())->ownerDecision((int) $me['id'], (int) ($_POST['id'] ?? 0), $do);
            flash($ok ? 'ok' : 'err', $msg);
        } catch (PDOException $e) { flash('err', 'Action impossible : erreur de base de données.'); }
    }
}
redirect('equipment-requests');
