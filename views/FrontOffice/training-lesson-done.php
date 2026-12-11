<?php
// Marquer un cours comme terminé : met à jour la progression (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';

$me = requireAuth(); $fid = (int) ($_POST['formation_id'] ?? 0); $cid = (int) ($_POST['course_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try { [$ok, $msg] = (new EnrollmentController())->completeLesson((int) $me['id'], $fid, $cid); flash($ok ? 'ok' : 'err', $msg); }
    catch (PDOException $e) { flash('err', 'Enregistrement impossible : erreur de base de données.'); }
}
redirect('training-formation', ['id' => $fid, 'course' => $cid]);
