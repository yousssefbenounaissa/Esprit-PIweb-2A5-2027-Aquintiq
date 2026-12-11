<?php
// S'inscrire à une formation (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';

$me = requireAuth(); $fid = (int) ($_POST['formation_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $f = (new FormationController())->getFormationById($fid);
        if (!$f) flash('err', 'Formation introuvable.');
        else { [$ok, $msg] = (new EnrollmentController())->enroll($f, (int) $me['id']); flash($ok ? 'ok' : 'err', $msg); }
    } catch (PDOException $e) { flash('err', 'Inscription impossible : erreur de base de données.'); }
}
redirect('training-formation', ['id' => $fid]);
