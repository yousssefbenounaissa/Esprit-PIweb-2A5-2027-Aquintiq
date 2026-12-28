<?php
// Supprimer une programmation de SA ferme (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $sC = new IrrigationScheduleController(); $s = $sC->getScheduleById((int) ($_POST['id'] ?? 0)); $z = $s ? irrZoneFor((int) $s['zone_id'], $me) : null;
        if (!$s || !$z) flash('err', 'Programmation introuvable.');
        else { $farm = (int) $z['farm_id']; $sC->deleteSchedule((int) $s['id']); flash('ok', 'Programmation « ' . $s['name'] . ' » supprimée.'); }
    } catch (PDOException $e) { flash('err', 'Suppression impossible.'); }
}
redirect('irrigation-planning', $farm ? ['farm' => $farm] : []);
