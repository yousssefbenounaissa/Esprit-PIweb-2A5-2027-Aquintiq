<?php
// Irrigation – tableau de bord : état des zones, réservoir, alertes ; démarrer / arrêter l'arrosage d'une zone. Tout vient de la base de données.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';
require_once __DIR__ . '/../../includes/demo-seed.php';

$me = irrAccess();
demoSeedIrrigation();
$farms = []; $farm = null; $zones = $alerts = $upcoming = $usage = []; $tank = null; $running = null;
try {
    [$farms, $farm] = irrFarmContext($me);
    if ($farm) {
        $opC = new IrrigationOperationController(); $zC = new IrrigationZoneController(); $sC = new IrrigationScheduleController();
        $opC->settle((int) $farm['id']);
        $zones = $zC->getZonesWithDetails([(int) $farm['id']]);
        $tank = $opC->getTank((int) $farm['id']);
        $running = $opC->runningInFarm((int) $farm['id']);
        $schedules = $sC->getSchedulesWithDetails([(int) $farm['id']]);
        $alerts = $opC->alerts($zones, $tank, $schedules);
        $upcoming = $sC->upcoming($schedules, 3);
        $usage = $opC->dailyUsage((int) $farm['id'], 2);
    }
} catch (PDOException $e) {
    flash('err', irrDbError($e));
}
$flash = takeFlash();
$farmId = $farm ? (int) $farm['id'] : null;
$avg = $zones ? (int) round(array_sum(array_column($zones, 'soil_moisture')) / count($zones)) : 0;
$title = 'Irrigation | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1>Irrigation</h1><p class="lead">Arrosez vos zones, suivez l’humidité du sol et le niveau du réservoir.</p></div></header>
<section class="wrap ir">
  <?= irrTabs('irrigation', $farmId) ?>
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?= irrFarmPicker('irrigation', $farms, $farm) ?>
  <?php if (!$farm): ?>
    <p class="pl-empty">Aucune ferme à piloter pour le moment. <?php if (($me['role'] ?? '') === 'Agriculteur'): ?><a href="<?= e(url('farm-form')) ?>">Ajoutez une ferme</a> puis ses parcelles, ensuite créez vos zones d’irrigation.<?php else: ?>Une ferme doit vous être affectée.<?php endif; ?></p>
  <?php elseif (!$tank): ?>
    <p class="pl-empty">Les données d’irrigation n’ont pas pu être chargées (voir le message ci-dessus).</p>
  <?php else: ?>
  <div class="ir-stats">
    <article class="ir-stat"><span>Eau utilisée aujourd’hui</span><b><?= e(irrLitres($usage[1]['litres'] ?? 0)) ?></b><small>Hier : <?= e(irrLitres($usage[0]['litres'] ?? 0)) ?></small></article>
    <article class="ir-stat"><span>Humidité moyenne du sol</span><b><?= $zones ? $avg . ' %' : '—' ?></b><small><?= count($zones) ?> zone(s)</small></article>
    <article class="ir-stat"><span>Réservoir</span><b><?= e((string) $tank['pct']) ?> %</b><small><?= e(irrLitres($tank['level_l'])) ?> sur <?= e(irrLitres($tank['capacity_l'])) ?></small></article>
    <article class="ir-stat"><span>Pompe</span><b><span class="chip <?= $running ? 'ok' : 'off' ?>"><?= $running ? 'En marche' : 'À l’arrêt' ?></span></b><small><?= $running ? e($running['zone_name']) : 'Aucun arrosage en cours' ?></small></article>
  </div>

  <?php if ($alerts): ?><div class="ir-alerts">
    <?php foreach (array_slice($alerts, 0, 4) as $a): ?><p class="ir-alert <?= e($a['level']) ?>"><?= e($a['text']) ?></p><?php endforeach; ?>
  </div><?php endif; ?>

  <h2 class="ir-h">Zones</h2>
  <div class="ir-grid">
  <?php foreach ($zones as $z):
      [$stLabel, $stCls] = irrMoistureState($z);
      $op = $running && (int) $running['zone_id'] === (int) $z['id'] ? $running : null;
      $left = 0;
      $endTs = $startTs = 0;
      if ($op) { $st = new DateTimeImmutable($op['started_at'], new DateTimeZone('Africa/Tunis')); $startTs = $st->getTimestamp(); $endTs = $st->modify('+' . (int) $op['planned_min'] . ' minutes')->getTimestamp(); }
      $sugg = (new IrrigationZoneController())->suggestedMinutes($z, (int) $tank['flow_l_min']);
      $minutes = $sugg > 0 ? $sugg : min(15, (int) $z['max_duration_min']); ?>
    <article class="pl-card ir-zone">
      <h3><?= e($z['name']) ?> <span class="chip <?= e($stCls) ?>"><?= e($stLabel) ?></span></h3>
      <div class="pl-meta"><span><?= e($z['crop_name'] ?? 'Culture non précisée') ?></span><?php if ($z['plot_label']): ?><span><?= e($z['plot_label']) ?></span><?php endif; ?><span><?= e(fmtNum($z['area_m2'])) ?> m²</span></div>
      <div class="ir-moist"><b><?= (int) $z['soil_moisture'] ?> %</b><?= irrBar((int) $z['soil_moisture'], [(int) $z['min_moisture'], (int) $z['max_moisture']], $stCls) ?></div>
      <small class="pl-meta">Recommandé : <?= (int) $z['min_moisture'] ?> à <?= (int) $z['max_moisture'] ?> % · cible <?= (int) $z['target_moisture'] ?> %</small>
      <?php if ($op): ?>
        <div class="ir-timer" data-countdown data-start="<?= $startTs ?>" data-end="<?= $endTs ?>" data-now="<?= irrNow()->getTimestamp() ?>" data-settle="<?= e(url('irrigation-settle')) ?>" data-farm="<?= (int) $farm['id'] ?>" data-csrf="<?= e(csrfToken()) ?>">
          <p class="ir-run">Arrosage en cours : temps restant <b class="ir-clock" aria-live="off">--:--</b></p>
          <div class="ir-bar ok"><span style="width:0%"></span></div>
          <small>Prévu : <?= e(irrDuration((int) $op['planned_min'])) ?> · l’arrosage s’arrête tout seul à la fin du minuteur.</small>
        </div>
        <form class="inline-form" method="post" action="<?= e(url('irrigation-stop')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $op['id'] ?>"><input type="hidden" name="farm" value="<?= (int) $farm['id'] ?>"><button class="btn btn-red" type="submit">Arrêter</button></form>
      <?php else: ?>
        <form class="ir-start" method="post" action="<?= e(url('irrigation-start')) ?>" data-validate novalidate><?= csrfField() ?><input type="hidden" name="zone_id" value="<?= (int) $z['id'] ?>">
          <label>Durée (min)<input name="minutes" inputmode="numeric" value="<?= (int) $minutes ?>" required data-label="La durée" data-type="number" data-minval="1" data-maxval="<?= (int) $z['max_duration_min'] ?>"></label>
          <button class="btn btn-green" type="submit" <?= $running ? 'disabled title="La pompe est déjà utilisée"' : '' ?>>Arroser</button>
        </form>
        <details class="ir-more"><summary>Mettre à jour l’humidité mesurée</summary>
          <form class="ir-start" method="post" action="<?= e(url('irrigation-moisture')) ?>" data-validate novalidate><?= csrfField() ?><input type="hidden" name="zone_id" value="<?= (int) $z['id'] ?>">
            <label>Humidité (%)<input name="moisture" inputmode="numeric" value="<?= (int) $z['soil_moisture'] ?>" required data-label="L’humidité" data-type="number" data-minval="0" data-maxval="100"></label>
            <button class="btn-sec" type="submit">Enregistrer</button></form></details>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if (!$zones): ?><p class="pl-empty">Aucune zone pour cette ferme. <a href="<?= e(url('irrigation-zone-form', ['farm' => (int) $farm['id']])) ?>">Créer la première zone</a>.</p><?php endif; ?>

  <?php if ($upcoming): ?><h2 class="ir-h">Prochains arrosages programmés</h2>
  <ul class="ir-list"><?php foreach ($upcoming as $u): ?><li><b><?= e($u['schedule']['name']) ?></b> · <?= e($u['schedule']['zone_name']) ?><span><?= e(date('d/m', strtotime($u['date']))) ?> à <?= e($u['time']) ?> · <?= e(irrDuration((int) $u['schedule']['duration_min'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  <?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
