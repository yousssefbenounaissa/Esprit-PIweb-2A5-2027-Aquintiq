<?php
// Suppression d'une parcelle, en POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlotController.php';

requireRole('Administrateur');
$farmId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $plotC = new PlotController();
            $plot  = $plotC->getPlotById((int) ($_POST['id'] ?? 0));
            if (!$plot) flash('err', 'Parcelle introuvable.');
            else { $farmId = (int) $plot['farm_id']; $plotC->deletePlot((int) $plot['id']); flash('ok', 'Parcelle « ' . $plot['label'] . ' » supprimée.'); }
        } catch (PDOException $e) {
            flash('err', 'Suppression impossible : cette parcelle est liée à d’autres données (événements d’irrigation…).');
        }
    }
}
redirect('admin-plots', $farmId ? ['farm' => $farmId] : []);
