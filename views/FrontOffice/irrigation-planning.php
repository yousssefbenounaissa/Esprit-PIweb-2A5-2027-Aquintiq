<?php
// Irrigation – planning : liste des programmations de la ferme (activer / désactiver, lancer maintenant, modifier, supprimer).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess();
$farms = []; $farm = null; $schedules = $upcoming = [];
try {
    [$farms, $farm] = irrFarmContext($me);
    if ($farm) { $sC = new IrrigationScheduleController(); $schedules = $sC->getSchedulesWithDetails([(int) $farm['id']]); $upcoming = $sC->upcoming($schedules, 5); }
} catch (PDOException $e) {
    flash('err', irrDbError($e));
}
$flash = takeFlash(); $farmId = $farm ? (int) $farm['id'] : null;
$title = 'Planning d’irrigation | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1>Planning d’irrigation</h1><p class="lead">Programmez les arrosages : une seule zone à la fois, car la pompe est unique.</p></div></header>
<section class="wrap ir">
  <?= irrTabs('irrigation-planning', $farmId) ?>
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?= irrFarmPicker('irrigation-planning', $farms, $farm) ?>
  <?php if ($farm): ?>
  <p><a class="btn btn-green" href="<?= e(url('irrigation-schedule-form', ['farm' => (int) $farm['id']])) ?>">+ Nouvelle programmation</a></p>
  <div class="t-scroll"><table class="ir-tbl">
    <thead><tr><th>Programmation</th><th>Zone</th><th>Quand</th><th>Durée</th><th>État</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($schedules as $s): ?>
      <tr class="<?= $s['enabled'] ? '' : 'off' ?>">
        <td><b><?= e($s['name']) ?></b></td>
        <td><?= e($s['zone_name']) ?></td>
        <td><?= e(IrrigationScheduleController::describe($s)) ?></td>
        <td><?= e(irrDuration((int) $s['duration_min'])) ?></td>
        <td><span class="chip <?= $s['enabled'] ? 'ok' : 'off' ?>"><?= $s['enabled'] ? 'Activée' : 'Désactivée' ?></span></td>
        <td class="r">
          <form class="inline-form" method="post" action="<?= e(url('irrigation-schedule-run')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="act link-btn" type="submit">Lancer maintenant</button></form>
          <form class="inline-form" method="post" action="<?= e(url('irrigation-schedule-toggle')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="act link-btn" type="submit"><?= $s['enabled'] ? 'Désactiver' : 'Activer' ?></button></form>
          <a class="act" href="<?= e(url('irrigation-schedule-form', ['id' => (int) $s['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('irrigation-schedule-delete')) ?>" data-confirm="Supprimer la programmation « <?= e($s['name']) ?> » ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$schedules): ?><tr><td colspan="6">Aucune programmation pour cette ferme.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?php if ($upcoming): ?><h2 class="ir-h">Prochains arrosages</h2>
  <ul class="ir-list"><?php foreach ($upcoming as $u): ?><li><b><?= e($u['schedule']['name']) ?></b> · <?= e($u['schedule']['zone_name']) ?><span><?= e(date('d/m/Y', strtotime($u['date']))) ?> à <?= e($u['time']) ?> · <?= e(irrDuration((int) $u['schedule']['duration_min'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  <p class="note">Le site ne lance pas les arrosages tout seul (il n’y a pas de pompe branchée) : utilisez « Lancer maintenant » à l’heure prévue.</p>
  <?php else: ?><p class="pl-empty">Aucune ferme à piloter pour le moment.</p><?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
