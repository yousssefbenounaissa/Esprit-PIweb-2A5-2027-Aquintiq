<?php
// Annuler sa propre inscription (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try { [$ok, $msg] = (new EnrollmentController())->cancel((int) ($_POST['enrollment_id'] ?? 0), (int) $me['id']); flash($ok ? 'ok' : 'err', $msg); }
    catch (PDOException $e) { flash('err', 'Annulation impossible : erreur de base de données.'); }
}
redirect('training');
