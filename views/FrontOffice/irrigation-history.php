<?php
// Irrigation – historique des arrosages de la ferme (filtres : zone, statut, période).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess();
$farms = []; $farm = null; $ops = $zones = [];
$zoneF = isset($_GET['zone']) ? (int) $_GET['zone'] : 0; $statusF = (string) ($_GET['status'] ?? ''); $daysF = (int) ($_GET['days'] ?? 30);
if (!in_array($daysF, [0, 7, 30, 90], true)) $daysF = 30;
try {
    [$farms, $farm] = irrFarmContext($me);
    if ($farm) {
        $opC = new IrrigationOperationController(); $opC->settle((int) $farm['id']);
        $zones = (new IrrigationZoneController())->getZonesWithDetails([(int) $farm['id']]);
        $ops = $opC->getHistory([(int) $farm['id']], $zoneF ?: null, $statusF, $daysF);
    }
} catch (PDOException $e) {
    flash('err', irrDbError($e));
}
$flash = takeFlash(); $farmId = $farm ? (int) $farm['id'] : null;
$title = 'Historique d’irrigation | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1>Historique</h1><p class="lead">Tous les arrosages : durée, eau utilisée et humidité avant / après.</p></div></header>
<section class="wrap ir">
  <?= irrTabs('irrigation-history', $farmId) ?>
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if ($farm): ?>
  <form class="ir-filters" method="get" action="<?= e(url('irrigation-history')) ?>">
    <?php if (count($farms) > 1): ?><label>Ferme <select name="farm" onchange="this.form.submit()"><?php foreach ($farms as $f): ?><option value="<?= (int) $f['id'] ?>" <?= (int) $f['id'] === (int) $farm['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?></select></label><?php else: ?><input type="hidden" name="farm" value="<?= (int) $farm['id'] ?>"><?php endif; ?>
    <label>Zone <select name="zone" onchange="this.form.submit()"><option value="">Toutes</option><?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>" <?= $zoneF === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['name']) ?></option><?php endforeach; ?></select></label>
    <label>Statut <select name="status" onchange="this.form.submit()"><option value="">Tous</option><?php foreach (['En cours', 'Terminée', 'Arrêtée'] as $s): ?><option <?= $statusF === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></label>
    <label>Période <select name="days" onchange="this.form.submit()"><?php foreach ([7 => '7 jours', 30 => '30 jours', 90 => '90 jours', 0 => 'Tout'] as $v => $lab): ?><option value="<?= $v ?>" <?= $daysF === $v ? 'selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></label>
    <noscript><button class="btn-sec" type="submit">Filtrer</button></noscript>
  </form>
  <div class="t-scroll"><table class="ir-tbl">
    <thead><tr><th>Début</th><th>Zone</th><th>Durée</th><th>Eau</th><th>Humidité</th><th>Déclenchement</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($ops as $o): ?>
      <tr>
        <td><?= e(date('d/m/Y H:i', strtotime($o['started_at']))) ?></td>
        <td><?= e($o['zone_name']) ?></td>
        <td><?= $o['status'] === 'En cours' ? '<small>prévu ' . e(irrDuration((int) $o['planned_min'])) . '</small>' : e(irrDuration((int) $o['duration_min'])) . ' <small>/ ' . e(irrDuration((int) $o['planned_min'])) . '</small>' ?></td>
        <td><?= $o['status'] === 'En cours' ? '—' : e(irrLitres($o['volume_l'])) ?></td>
        <td><?= (int) $o['moisture_before'] ?> % → <?= $o['moisture_after'] === null ? '…' : (int) $o['moisture_after'] . ' %' ?></td>
        <td><?= e($o['trigger_type']) ?></td>
        <td><span class="chip <?= $o['status'] === 'Terminée' ? 'ok' : ($o['status'] === 'En cours' ? 'info' : 'off') ?>"><?= e($o['status']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$ops): ?><tr><td colspan="7">Aucun arrosage pour ces critères.</td></tr><?php endif; ?>
    </tbody></table></div>
  <p class="note"><?= count($ops) ?> arrosage(s) · total <?= e(irrLitres(array_sum(array_column($ops, 'volume_l')))) ?></p>
  <?php else: ?><p class="pl-empty">Aucune ferme à piloter pour le moment.</p><?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
