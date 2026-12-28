<?php
// Activer / désactiver une programmation (POST + CSRF). Réactiver est refusé si elle chevauche une autre programmation.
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
            if (!$s['enabled'] && ($c = $sC->conflicts($s, (int) $s['id'], $farm))) flash('err', $c[0]);
            else { $sC->setEnabled((int) $s['id'], !$s['enabled']); flash('ok', $s['enabled'] ? 'Programmation désactivée.' : 'Programmation activée.'); }
        }
    } catch (PDOException $e) { flash('err', irrDbError($e)); }
}
redirect('irrigation-planning', $farm ? ['farm' => $farm] : []);
