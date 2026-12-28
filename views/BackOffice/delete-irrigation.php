<?php
// Suppression d'une zone, d'une programmation ou d'une ligne d'historique (Back Office), en POST + jeton CSRF.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/IrrigationZoneController.php';
require_once __DIR__ . '/../../controllers/IrrigationScheduleController.php';
require_once __DIR__ . '/../../controllers/IrrigationOperationController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $id = (int) ($_POST['id'] ?? 0);
        switch ($_POST['type'] ?? '') {
            case 'zone':
                $zC = new IrrigationZoneController(); $z = $zC->getZoneById($id);
                if (!$z) flash('err', 'Zone introuvable.');
                elseif ($msg = $zC->deleteError($id)) flash('err', $msg);
                else { $zC->deleteZone($id); flash('ok', 'Zone « ' . $z['name'] . ' » supprimée.'); }
                break;
            case 'schedule':
                $sC = new IrrigationScheduleController(); $s = $sC->getScheduleById($id);
                if (!$s) flash('err', 'Programmation introuvable.'); else { $sC->deleteSchedule($id); flash('ok', 'Programmation « ' . $s['name'] . ' » supprimée.'); }
                break;
            case 'operation':
                $msg = (new IrrigationOperationController())->deleteOperation($id);
                flash($msg ? 'err' : 'ok', $msg ?? 'Ligne d’historique supprimée.');
                break;
            default: flash('err', 'Type inconnu.');
        }
    } catch (PDOException $e) { flash('err', 'Suppression impossible.'); }
}
redirect('admin-irrigation');
