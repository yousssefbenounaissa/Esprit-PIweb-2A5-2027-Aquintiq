<?php
// Arrêter l'arrosage en cours (POST + CSRF) : l'opération est enregistrée avec la durée réelle, le volume et l'humidité estimée.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $opC = new IrrigationOperationController(); $op = $opC->getOperationById((int) ($_POST['id'] ?? 0));
        if (!$op || !(new IrrigationZoneController())->canUseFarm((int) $op['farm_id'], $me)) flash('err', 'Arrosage introuvable.');
        else {
            $farm = (int) $op['farm_id'];
            $err = $opC->stop((int) $op['id']);
            if ($err) flash('err', $err); else { $done = $opC->getOperationById((int) $op['id']); flash('ok', 'Arrosage arrêté : ' . irrDuration((int) $done['duration_min']) . ', ' . irrLitres($done['volume_l']) . '.'); }
        }
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation', $farm ? ['farm' => $farm] : []);
