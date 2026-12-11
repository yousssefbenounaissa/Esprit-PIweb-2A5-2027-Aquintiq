<?php
// Plans de plantation – Front Office : plans de ses fermes (propriétaire ou technicien ; l'administrateur voit tout) avec avancement des tâches.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/PlantingPlanController.php';
require_once __DIR__ . '/../../controllers/PlanTaskController.php';

$me = requireAuth();
require_once __DIR__ . '/../../includes/demo-seed.php'; demoSeedPlantation();
$plans = []; $tasks = [];
try {
    $plans = (new PlantingPlanController())->getPlansWithDetails(($me['role'] ?? '') === 'Administrateur' ? null : (int) $me['id']);
    $tasks = (new PlanTaskController())->getTasksByPlanIds(array_column($plans, 'id'));
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$title = 'Plans de plantation | AQUINTIQ'; $currentPage = 'planting';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('calendar', 40) ?></span><h1>Plans de plantation</h1><p class="lead">Quoi planter, sur quelle ferme et à quelle période, avec les tâches à faire.</p>
  <?php if (in_array($me['role'] ?? '', ['Agriculteur', 'Technicien', 'Administrateur'], true)): ?><p><a class="btn btn-green" href="<?= e(url('planting-form')) ?>">+ Nouveau plan</a></p><?php endif; ?></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <div class="pl-grid">
  <?php foreach ($plans as $p):
    $tot = (int) $p['tasks_total']; $dn = (int) $p['tasks_done']; $pct = $tot ? (int) round($dn * 100 / $tot) : 0; ?>
    <article class="pl-card">
      <h3><?= e($p['crop_name']) ?> – <?= e($p['farm_name']) ?></h3>
      <div class="pl-meta"><span class="tr-chip info"><?= e((string) $p['season']) ?></span><span>Du <b><?= e((string) $p['start_date']) ?></b> au <b><?= e((string) $p['end_date']) ?></b></span></div>
      <?= $tot ? trProgress($pct) . '<small class="pl-meta">' . $dn . '/' . $tot . ' tâche(s) terminée(s)</small>' : '<small class="pl-meta">Aucune tâche pour le moment.</small>' ?>
      <div class="pl-actions"><a class="btn-sec" href="<?= e(url('planting-form', ['id' => (int) $p['id']])) ?>">Modifier</a>
        <form class="inline-form" method="post" action="<?= e(url('planting-delete')) ?>" data-confirm="Supprimer ce plan et ses tâches ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="link-btn" type="submit">Supprimer</button></form></div>
      <?php if (!empty($tasks[(int) $p['id']])): ?><ul class="pl-tasks">
        <?php foreach ($tasks[(int) $p['id']] as $t): ?>
          <li class="<?= $t['done'] ? 'done' : '' ?>"><span><span class="pl-t"><?= e($t['title']) ?></span> <small>· <?= e((string) $t['due_date']) ?></small></span>
            <form class="inline-form" method="post" action="<?= e(url('planting-task-toggle')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="from" value="planting">
              <button class="link-btn" type="submit"><?= $t['done'] ? 'Remettre à faire' : 'Terminer' ?></button></form></li>
        <?php endforeach; ?></ul><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if (!$plans): ?><p class="pl-empty">Aucun plan de plantation pour le moment. Cliquez sur « + Nouveau plan », choisissez votre ferme et une parcelle.</p><?php endif; ?>
</section>
<?php $extraScripts = '<script src="' . asset('js/planting.js') . '"></script>'; require __DIR__ . '/includes/bottom.php';
