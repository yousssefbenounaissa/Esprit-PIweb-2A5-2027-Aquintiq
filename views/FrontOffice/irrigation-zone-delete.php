<?php
// Supprimer une zone de SA ferme (POST + CSRF). Refusé pendant un arrosage ; l'historique est conservé.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $zC = new IrrigationZoneController(); $z = irrZoneFor((int) ($_POST['id'] ?? 0), $me);
        if (!$z) flash('err', 'Zone introuvable.');
        else {
            $farm = (int) $z['farm_id'];
            if ($msg = $zC->deleteError((int) $z['id'])) flash('err', $msg);
            else { $zC->deleteZone((int) $z['id']); flash('ok', 'Zone « ' . $z['name'] . ' » supprimée.'); }
        }
    } catch (PDOException $e) { flash('err', 'Suppression impossible.'); }
}
redirect('irrigation-zones', $farm ? ['farm' => $farm] : []);
