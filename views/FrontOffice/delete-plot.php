<?php
// L'agriculteur supprime une parcelle de sa ferme (POST + jeton CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';
require_once __DIR__ . '/../../controllers/PlotController.php';

$me = requireAuth();
$farmId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $farmC = new FarmController(); $plotC = new PlotController();
            $plot = $plotC->getPlotById((int) ($_POST['id'] ?? 0));
            $farm = $plot ? $farmC->getFarmById((int) $plot['farm_id']) : null;
            if (!$plot || !$farm || !$farmC->canManage($farm, $me)) flash('err', 'Parcelle introuvable.');
            else { $farmId = (int) $farm['id']; $plotC->deletePlot((int) $plot['id']); flash('ok', 'Parcelle « ' . $plot['label'] . ' » supprimée.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible : cette parcelle est liée à d’autres données (événements d’irrigation…).');
        }
    }
}
$farmId ? redirect('farm', ['id' => $farmId]) : redirect('farms');
