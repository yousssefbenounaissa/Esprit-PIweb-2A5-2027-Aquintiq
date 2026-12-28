<?php
// Crée une zone d'irrigation pour chaque parcelle de la ferme qui n'en a pas encore (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = (int) ($_POST['farm'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    elseif (!($zC = new IrrigationZoneController())->canUseFarm($farm, $me)) flash('err', 'Ferme introuvable.');
    else try {
        $n = $zC->createFromPlots($farm);
        flash($n ? 'ok' : 'err', $n ? $n . ' zone(s) créée(s) à partir de vos parcelles.' : 'Toutes les parcelles de cette ferme ont déjà une zone.');
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation-zones', $farm ? ['farm' => $farm] : []);
