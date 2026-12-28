<?php
// Démarrer l'arrosage d'une zone (POST + CSRF). Les règles (réservoir, une zone à la fois, durée max, humidité) sont dans IrrigationOperationController::start().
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
            $m = trim((string) ($_POST['minutes'] ?? ''));
            $err = !ctype_digit($m) ? 'Entrez une durée valide (en minutes).' : (new IrrigationOperationController())->start($z, (int) $m, 'Manuel', null, (int) $me['id']);
            if ($err) flash('err', $err); else flash('ok', 'Arrosage de « ' . $z['name'] . ' » démarré pour ' . irrDuration((int) $m) . '.');
        }
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation', $farm ? ['farm' => $farm] : []);
