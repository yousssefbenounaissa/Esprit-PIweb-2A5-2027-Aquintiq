<?php
// Irrigation – zones : liste, ajout, modification, suppression des zones de la ferme choisie.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess();
$farms = []; $farm = null; $zones = []; $free = [];
try {
    [$farms, $farm] = irrFarmContext($me);
    if ($farm) { $zc = new IrrigationZoneController(); $zones = $zc->getZonesWithDetails([(int) $farm['id']]); $free = $zc->plotsWithoutZone((int) $farm['id']); }
} catch (PDOException $e) {
    flash('err', irrDbError($e));
}
$flash = takeFlash(); $farmId = $farm ? (int) $farm['id'] : null;
$title = 'Zones d’irrigation | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1>Zones d’irrigation</h1><p class="lead">Chaque zone a ses seuils d’humidité : le tableau de bord vous dit quand arroser.</p></div></header>
<section class="wrap ir">
  <?= irrTabs('irrigation-zones', $farmId) ?>
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?= irrFarmPicker('irrigation-zones', $farms, $farm) ?>
  <?php if ($farm): ?>
  <?php if ($free): ?>
  <div class="ir-panel" style="margin-bottom:1.2rem">
    <b><?= count($free) ?> parcelle(s) de « <?= e($farm['name']) ?> » n’ont pas encore de zone d’irrigation :</b>
    <?= e(implode(', ', array_map(fn($p) => $p['label'] . ($p['crop_name'] ? ' (' . $p['crop_name'] . ')' : ''), $free))) ?>.
    <form method="post" action="<?= e(url('irrigation-zones-import')) ?>" style="margin-top:.8rem"><?= csrfField() ?><input type="hidden" name="farm" value="<?= (int) $farm['id'] ?>"><button class="btn btn-green" type="submit">Créer une zone pour chaque parcelle</button></form>
  </div>
  <?php endif; ?>
  <p><a class="btn btn-green" href="<?= e(url('irrigation-zone-form', ['farm' => (int) $farm['id']])) ?>">+ Nouvelle zone</a></p>
  <div class="t-scroll"><table class="ir-tbl">
    <thead><tr><th>Zone</th><th>Parcelle / culture</th><th>Surface</th><th>Seuils (min / cible / max)</th><th>Humidité</th><th>Programmations</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($zones as $z): [$stLabel, $stCls] = irrMoistureState($z); ?>
      <tr>
        <td><b><?= e($z['name']) ?></b></td>
        <td><?= $z['plot_label'] ? e($z['plot_label']) : '<small>—</small>' ?><br><small><?= e($z['crop_name'] ?? 'Culture non précisée') ?></small></td>
        <td><?= e(fmtNum($z['area_m2'])) ?> m²</td>
        <td><?= (int) $z['min_moisture'] ?> / <?= (int) $z['target_moisture'] ?> / <?= (int) $z['max_moisture'] ?> %<br><small>durée max <?= (int) $z['max_duration_min'] ?> min</small></td>
        <td><span class="chip <?= e($stCls) ?>"><?= (int) $z['soil_moisture'] ?> %</span> <small><?= e($stLabel) ?></small></td>
        <td><?= (int) $z['schedules_count'] ?></td>
        <td class="r">
          <a class="act" href="<?= e(url('irrigation-zone-form', ['id' => (int) $z['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('irrigation-zone-delete')) ?>" data-confirm="Supprimer la zone « <?= e($z['name']) ?> » et ses programmations ? L’historique est conservé."><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $z['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$zones): ?><tr><td colspan="7">Aucune zone pour cette ferme.<?= $free ? ' Utilisez le bouton ci-dessus pour les créer à partir de vos parcelles.' : ' Cette ferme n’a pas encore de parcelle : ajoutez-en dans « Fermes & Parcelles », ou créez une zone libre.' ?></td></tr><?php endif; ?>
    </tbody></table></div>
  <?php else: ?><p class="pl-empty">Aucune ferme à piloter pour le moment.</p><?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
