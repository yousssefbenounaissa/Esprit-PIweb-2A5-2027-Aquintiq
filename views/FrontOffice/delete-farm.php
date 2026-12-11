<?php
// L'agriculteur supprime SA ferme (POST + jeton CSRF). Refusé tant qu'elle contient des parcelles.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';

$me = requireAuth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $farmC = new FarmController();
            $farm = $farmC->getFarmById((int) ($_POST['id'] ?? 0));
            if (!$farm || !$farmC->canManage($farm, $me)) flash('err', 'Ferme introuvable.');
            elseif ($msg = $farmC->deleteError((int) $farm['id'])) { flash('err', $msg); redirect('farm', ['id' => (int) $farm['id']]); }
            else { $farmC->deleteFarm((int) $farm['id']); flash('ok', 'Ferme « ' . $farm['name'] . ' » supprimée.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible : cette ferme est liée à d’autres données.');
        }
    }
}
redirect('farms');
