<?php
// Mettre à jour l'humidité mesurée d'une zone (POST + CSRF).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $z = irrZoneFor((int) ($_POST['zone_id'] ?? 0), $me);
        if (!$z) flash('err', 'Zone introuvable.');
        else {
            $farm = (int) $z['farm_id'];
            $err = (new IrrigationOperationController())->updateMoisture((int) $z['id'], trim((string) ($_POST['moisture'] ?? '')));
            if ($err) flash('err', $err); else flash('ok', 'Humidité de « ' . $z['name'] . ' » mise à jour.');
        }
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation', $farm ? ['farm' => $farm] : []);
