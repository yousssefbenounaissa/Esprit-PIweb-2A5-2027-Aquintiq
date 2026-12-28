<?php
// Irrigation – eau : niveau du réservoir, remplissage, réglages de la pompe, consommation des 7 derniers jours.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess();
$farms = []; $farm = null; $tank = null; $usage = []; $running = null;
try {
    [$farms, $farm] = irrFarmContext($me);
    if ($farm) { $opC = new IrrigationOperationController(); $opC->settle((int) $farm['id']); $tank = $opC->getTank((int) $farm['id']); $usage = $opC->dailyUsage((int) $farm['id'], 7); $running = $opC->runningInFarm((int) $farm['id']); }
} catch (PDOException $e) {
    flash('err', irrDbError($e));
}
$flash = takeFlash(); $farmId = $farm ? (int) $farm['id'] : null;
$max = max(1, ...array_column($usage ?: [['litres' => 1]], 'litres'));
$tone = $tank ? ($tank['pct'] <= 5 ? 'bad' : ($tank['pct'] < (int) $tank['min_level_pct'] ? 'warn' : 'ok')) : 'ok';
$title = 'Eau et réservoir | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1>Eau et réservoir</h1><p class="lead">Niveau du réservoir, remplissage et consommation des 7 derniers jours.</p></div></header>
<section class="wrap ir">
  <?= irrTabs('irrigation-water', $farmId) ?>
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?= irrFarmPicker('irrigation-water', $farms, $farm) ?>
  <?php if ($farm): ?>
  <div class="ir-two">
    <article class="ir-panel">
      <h2 class="ir-h">Réservoir</h2>
      <p class="ir-big"><?= e((string) $tank['pct']) ?> %</p>
      <?= irrBar((int) round($tank['pct']), [(int) $tank['min_level_pct']], $tone) ?>
      <p class="pl-meta"><?= e(irrLitres($tank['level_l'])) ?> sur <?= e(irrLitres($tank['capacity_l'])) ?> · minimum <?= (int) $tank['min_level_pct'] ?> %</p>
      <div class="ir-refill">
        <?php foreach (['500' => '+ 500 L', '1000' => '+ 1 000 L', 'full' => 'Remplir'] as $v => $lab): ?>
          <form class="inline-form" method="post" action="<?= e(url('irrigation-refill')) ?>"><?= csrfField() ?><input type="hidden" name="farm" value="<?= (int) $farm['id'] ?>"><input type="hidden" name="liters" value="<?= e((string) $v) ?>"><button class="btn-sec" type="submit"><?= e($lab) ?></button></form>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="ir-panel">
      <h2 class="ir-h">Pompe et réservoir</h2>
      <form class="form" method="post" action="<?= e(url('irrigation-tank-save')) ?>" data-validate novalidate><?= csrfField() ?><input type="hidden" name="farm" value="<?= (int) $farm['id'] ?>">
        <label>Capacité du réservoir (L)<input name="capacity_l" inputmode="numeric" value="<?= (int) $tank['capacity_l'] ?>" required data-label="La capacité" data-type="number" data-minval="100" data-maxval="1000000"></label>
        <label>Débit de la pompe (L/min)<input name="flow_l_min" inputmode="numeric" value="<?= (int) $tank['flow_l_min'] ?>" required data-label="Le débit" data-type="number" data-minval="1" data-maxval="500"></label>
        <label>Niveau minimum pour les arrosages programmés (%)<input name="min_level_pct" inputmode="numeric" value="<?= (int) $tank['min_level_pct'] ?>" required data-label="Le seuil" data-type="number" data-minval="1" data-maxval="90"></label>
        <button class="btn btn-green" type="submit">Enregistrer</button>
      </form>
      <p class="pl-meta">Pompe : <span class="chip <?= $running ? 'ok' : 'off' ?>"><?= $running ? 'En marche (' . e($running['zone_name']) . ')' : 'À l’arrêt' ?></span></p>
    </article>
  </div>
  <h2 class="ir-h">Consommation sur 7 jours</h2>
  <div class="ir-chart" role="img" aria-label="Eau utilisée par jour">
    <?php foreach ($usage as $u): ?><div><span style="height:<?= (int) round($u['litres'] / $max * 100) ?>%" title="<?= e(irrLitres($u['litres'])) ?>"></span><small><?= e(date('d/m', strtotime($u['date']))) ?></small><b><?= (int) $u['litres'] ?></b></div><?php endforeach; ?>
  </div>
  <p class="note">Total : <?= e(irrLitres(array_sum(array_column($usage, 'litres')))) ?> (volume en litres au-dessus de chaque barre).</p>
  <?php else: ?><p class="pl-empty">Aucune ferme à piloter pour le moment.</p><?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
