<?php
// Lancer maintenant une programmation (POST + CSRF) : démarre l'arrosage de sa zone pour sa durée, avec les mêmes règles qu'un arrosage manuel
// (réservoir, une zone à la fois…) et, en plus, le niveau minimum du réservoir.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess(); $farm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) flash('err', 'Session expirée, veuillez réessayer.');
    else try {
        $sC = new IrrigationScheduleController(); $s = $sC->getScheduleById((int) ($_POST['id'] ?? 0)); $z = $s ? irrZoneFor((int) $s['zone_id'], $me) : null;
        if (!$s || !$z) flash('err', 'Programmation introuvable.');
        else {
            $farm = (int) $z['farm_id'];
            $err = (new IrrigationOperationController())->start($z, (int) $s['duration_min'], 'Planifié', (int) $s['id'], (int) $me['id']);
            if ($err) flash('err', $err); else flash('ok', 'Programmation « ' . $s['name'] . ' » lancée : ' . $z['name'] . ' pour ' . irrDuration((int) $s['duration_min']) . '.');
        }
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation-planning', $farm ? ['farm' => $farm] : []);
