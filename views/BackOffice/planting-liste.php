<?php
// Plans de plantation (Back Office) : plans et tâches, avancement, modifier / supprimer.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/PlantingPlanController.php';
require_once __DIR__ . '/../../controllers/PlanTaskController.php';

requireRole('Administrateur');
require_once __DIR__ . '/../../includes/demo-seed.php'; demoSeedPlantation();
$plans = $tasks = [];
try {
    $plans = (new PlantingPlanController())->getPlansWithDetails();
    $tasks = (new PlanTaskController())->getAllWithPlan();
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.');
}
$flash = takeFlash();
$del = fn(string $type, int $id, string $msg) => '<form class="inline-form" method="post" action="' . e(url('admin-planting-delete')) . '" data-confirm="' . e($msg) . '">' . csrfField()
    . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . $id . '"><button class="act del link-btn" type="submit">Supprimer</button></form>';
$title = 'Admin – Plans de plantation | AQUINTIQ'; $currentPage = 'admin-planting';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-title mod-title"><span class="mod-ic"><?= icon('calendar', 28) ?></span><div><h1>Plans de plantation</h1><p>Quoi planter, sur quelle ferme et à quelle période, avec les tâches à faire.</p></div></div>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Plans (<?= count($plans) ?>)</h2><a class="btn-add" href="<?= e(url('admin-planting-plan-form')) ?>">+ Ajouter</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Ferme</th><th>Culture</th><th>Saison</th><th>Début</th><th>Fin</th><th>Avancement</th><th class="r">Actions</th></tr></thead><tbody>
    <?php foreach ($plans as $p): $tot = (int) $p['tasks_total']; $dn = (int) $p['tasks_done']; $pct = $tot ? (int) round($dn * 100 / $tot) : 0; ?>
      <tr><td><?= (int) $p['id'] ?></td><td><?= e($p['farm_name']) ?></td><td><?= e($p['crop_name']) ?></td><td><?= e((string) $p['season']) ?></td><td><?= e((string) $p['start_date']) ?></td><td><?= e((string) $p['end_date']) ?></td>
        <td><?= $tot ? $dn . '/' . $tot . ' (' . $pct . ' %)' : 'Aucune tâche' ?></td>
        <td class="r"><a class="act" href="<?= e(url('admin-planting-plan-form', ['id' => (int) $p['id']])) ?>">Modifier</a><?= $del('plan', (int) $p['id'], 'Supprimer ce plan et ses ' . $tot . ' tâche(s) ?') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$plans): ?><tr><td colspan="8">Aucun plan de plantation.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Tâches (<?= count($tasks) ?>)</h2><a class="btn-add" href="<?= e(url('admin-planting-task-form')) ?>">+ Ajouter</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Plan</th><th>Titre</th><th>Échéance</th><th>Terminée</th><th class="r">Actions</th></tr></thead><tbody>
    <?php foreach ($tasks as $t): ?>
      <tr><td><?= (int) $t['id'] ?></td><td><?= e('#' . (int) $t['plan_id'] . ' ' . $t['farm_name'] . ' – ' . $t['crop_name']) ?></td><td><?= e($t['title']) ?></td><td><?= e((string) $t['due_date']) ?></td>
        <td><?= chip($t['done'] ? 'Oui' : 'Non') ?>
          <form class="inline-form" method="post" action="<?= e(url('planting-task-toggle')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="from" value="admin-planting">
            <button class="act link-btn" type="submit"><?= $t['done'] ? 'Remettre à faire' : 'Terminer' ?></button></form></td>
        <td class="r"><a class="act" href="<?= e(url('admin-planting-task-form', ['id' => (int) $t['id']])) ?>">Modifier</a><?= $del('task', (int) $t['id'], 'Supprimer la tâche « ' . $t['title'] . ' » ?') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$tasks): ?><tr><td colspan="6">Aucune tâche.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/planting.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
