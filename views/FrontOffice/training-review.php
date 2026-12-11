<?php
// Noter une formation (POST + CSRF) : un avis par apprenant inscrit, modifiable.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CourseReviewController.php';

$me = requireAuth(); $fid = (int) ($_POST['formation_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try { [$ok, $msg] = (new CourseReviewController())->saveFor((int) $me['id'], $fid, (string) ($_POST['rating'] ?? ''), (string) ($_POST['comment'] ?? '')); flash($ok ? 'ok' : 'err', $msg); }
    catch (PDOException $e) { flash('err', 'Avis impossible : erreur de base de données.'); }
}
redirect('training-formation', ['id' => $fid]);
