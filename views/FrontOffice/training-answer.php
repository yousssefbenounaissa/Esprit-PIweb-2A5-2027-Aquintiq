<?php
// Le formateur (ou un administrateur) répond à un apprenant (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/CourseChatController.php';

$me = requireAuth(); $fid = (int) ($_POST['formation_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try { [$ok, $msg] = (new CourseChatController())->reply($me, $fid, (int) ($_POST['farmer_id'] ?? 0), (string) ($_POST['body'] ?? '')); flash($ok ? 'ok' : 'err', $msg); }
    catch (PDOException $e) { flash('err', 'Envoi impossible : erreur de base de données.'); }
}
redirect('training-formation', ['id' => $fid]);
