<?php
// Irrigation (Back Office) : zones, programmations et historique des arrosages de toutes les fermes (filtre ?farm=ID).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation.php';
require_once __DIR__ . '/../../controllers/IrrigationZoneController.php';
require_once __DIR__ . '/../../controllers/IrrigationScheduleController.php';
require_once __DIR__ . '/../../controllers/IrrigationOperationController.php';
require_once __DIR__ . '/../../includes/demo-seed.php';

requireRole('Administrateur');
demoSeedIrrigation();
$farmId = isset($_GET['farm']) && (int) $_GET['farm'] > 0 ? (int) $_GET['farm'] : null;
try {
    $farms = (new FarmController())->getAllFarms();
    $ids = $farmId ? [$farmId] : null;
    $opC = new IrrigationOperationController(); $opC->settle($farmId);
    $zones = (new IrrigationZoneController())->getZonesWithDetails($ids);
    $schedules = (new IrrigationScheduleController())->getSchedulesWithDetails($ids);
    $ops = $opC->getHistory($ids, null, '', 0, 100);
} catch (PDOException $e) {
    $farms = $zones = $schedules = $ops = [];
    flash('err', irrDbError($e));
}
$flash = takeFlash();
$title = 'Admin – Irrigation | AQUINTIQ'; $currentPage = 'admin-irrigation';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('drop', 28) ?></span><div><h1>Irrigation</h1><p>Zones, programmations et historique des arrosages de toutes les fermes.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<form class="bform" method="get" action="<?= e(url('admin-irrigation')) ?>">
  <label>Filtrer par ferme<select name="farm" onchange="this.form.submit()"><option value="">Toutes les fermes</option>
    <?php foreach ($farms as $f): ?><option value="<?= (int) $f['id'] ?>" <?= $farmId === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?></select></label>
  <noscript><div class="full"><button class="btn-sec" type="submit">Filtrer</button></div></noscript>
</form>

<section class="card tcard">
  <div class="tcard-head"><h2>Zones d’irrigation (<?= count($zones) ?>)</h2><a class="btn-add" href="<?= e(url('admin-irrigation-zone-form', $farmId ? ['farm' => $farmId] : [])) ?>">+ Ajouter une zone</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Zone</th><th>Ferme</th><th>Parcelle</th><th>Culture</th><th>Surface</th><th>Seuils</th><th>Humidité</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($zones as $z): [$stLabel, $stCls] = irrMoistureState($z); ?>
      <tr>
        <td><?= (int) $z['id'] ?></td><td><?= e($z['name']) ?></td><td><?= e($z['farm_name']) ?></td>
        <td><?= $z['plot_label'] ? e($z['plot_label']) : '<small>—</small>' ?></td><td><?= $z['crop_name'] ? e($z['crop_name']) : '<small>—</small>' ?></td>
        <td><?= e(fmtNum($z['area_m2'])) ?> m²</td>
        <td><?= (int) $z['min_moisture'] ?> / <?= (int) $z['target_moisture'] ?> / <?= (int) $z['max_moisture'] ?> %</td>
        <td><span class="chip <?= e($stCls) ?>"><?= (int) $z['soil_moisture'] ?> %</span></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-irrigation-zone-form', ['id' => (int) $z['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-irrigation-delete')) ?>" data-confirm="Supprimer la zone « <?= e($z['name']) ?> » et ses programmations ?"><?= csrfField() ?><input type="hidden" name="type" value="zone"><input type="hidden" name="id" value="<?= (int) $z['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$zones): ?><tr><td colspan="9">Aucune zone.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="card tcard">
  <div class="tcard-head"><h2>Programmations (<?= count($schedules) ?>)</h2><a class="btn-add" href="<?= e(url('admin-irrigation-schedule-form', $farmId ? ['farm' => $farmId] : [])) ?>">+ Ajouter une programmation</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Nom</th><th>Zone</th><th>Ferme</th><th>Quand</th><th>Durée</th><th>État</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($schedules as $s): ?>
      <tr>
        <td><?= (int) $s['id'] ?></td><td><?= e($s['name']) ?></td><td><?= e($s['zone_name']) ?></td><td><?= e($s['farm_name']) ?></td>
        <td><?= e(IrrigationScheduleController::describe($s)) ?></td><td><?= e(irrDuration((int) $s['duration_min'])) ?></td>
        <td><span class="chip <?= $s['enabled'] ? 'ok' : 'off' ?>"><?= $s['enabled'] ? 'Activée' : 'Désactivée' ?></span></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-irrigation-schedule-form', ['id' => (int) $s['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-irrigation-delete')) ?>" data-confirm="Supprimer la programmation « <?= e($s['name']) ?> » ?"><?= csrfField() ?><input type="hidden" name="type" value="schedule"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$schedules): ?><tr><td colspan="8">Aucune programmation.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="card tcard">
  <div class="tcard-head"><h2>Historique des arrosages (<?= count($ops) ?> derniers)</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Début</th><th>Ferme</th><th>Zone</th><th>Durée</th><th>Eau</th><th>Déclenchement</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($ops as $o): ?>
      <tr>
        <td><?= (int) $o['id'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($o['started_at']))) ?></td><td><?= e($o['farm_name']) ?></td><td><?= e($o['zone_name']) ?></td>
        <td><?= e(irrDuration((int) $o['duration_min'])) ?> <small>/ <?= e(irrDuration((int) $o['planned_min'])) ?></small></td><td><?= e(irrLitres($o['volume_l'])) ?></td><td><?= e($o['trigger_type']) ?></td>
        <td><span class="chip <?= $o['status'] === 'Terminée' ? 'ok' : ($o['status'] === 'En cours' ? 'info' : 'off') ?>"><?= e($o['status']) ?></span></td>
        <td class="r"><?php if ($o['status'] !== 'En cours'): ?>
          <form class="inline-form" method="post" action="<?= e(url('admin-irrigation-delete')) ?>" data-confirm="Supprimer cette ligne de l’historique ?"><?= csrfField() ?><input type="hidden" name="type" value="operation"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$ops): ?><tr><td colspan="9">Aucun arrosage.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
