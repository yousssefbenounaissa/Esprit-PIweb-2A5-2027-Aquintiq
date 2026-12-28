<?php
// Remplir le réservoir (POST + CSRF) : une quantité en litres, ou « plein ».
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = (int) ($_POST['farm'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    elseif (!(new IrrigationZoneController())->canUseFarm($farm, $me)) flash('err', 'Ferme introuvable.');
    else try {
        $l = trim((string) ($_POST['liters'] ?? ''));
        $err = $l === 'full' ? (new IrrigationOperationController())->refill($farm, null) : (ctype_digit($l) ? (new IrrigationOperationController())->refill($farm, (int) $l) : 'Entrez une quantité valide.');
        if ($err) flash('err', $err); else flash('ok', $l === 'full' ? 'Réservoir rempli.' : 'Ajout de ' . irrLitres($l) . ' dans le réservoir.');
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation-water', $farm ? ['farm' => $farm] : []);
