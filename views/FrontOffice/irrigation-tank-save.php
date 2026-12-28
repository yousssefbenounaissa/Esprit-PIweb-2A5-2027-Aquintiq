<?php
// Réglages du réservoir et de la pompe (POST + CSRF) : capacité, débit, seuil minimum.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = (int) ($_POST['farm'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    elseif (!(new IrrigationZoneController())->canUseFarm($farm, $me)) flash('err', 'Ferme introuvable.');
    else try {
        $opC = new IrrigationOperationController();
        $d = ['capacity_l' => trim((string) ($_POST['capacity_l'] ?? '')), 'flow_l_min' => trim((string) ($_POST['flow_l_min'] ?? '')), 'min_level_pct' => trim((string) ($_POST['min_level_pct'] ?? ''))];
        $errs = $opC->validateTank($d, $opC->getTank($farm));
        if ($errs) flash('err', implode(' ', $errs)); else { $opC->updateTank($farm, $d); flash('ok', 'Réglages enregistrés.'); }
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation-water', $farm ? ['farm' => $farm] : []);
