<?php
/** Variables : $plans, $tasks, $farms, $crops, $seasons, $editPlan, $editTask, $oldPlan, $errPlan, $oldTask, $errTask, $flash */
$fp = fn(string $k) => $oldPlan[$k] ?? ($editPlan[$k] ?? '');
$ft = fn(string $k) => $oldTask[$k] ?? ($editTask[$k] ?? '');
$ep = fn(string $k) => isset($errPlan[$k]) ? '<span class="field-error">' . e($errPlan[$k]) . '</span>' : '';
$cp = fn(string $k) => isset($errPlan[$k]) ? 'invalid' : '';
$et = fn(string $k) => isset($errTask[$k]) ? '<span class="field-error">' . e($errTask[$k]) . '</span>' : '';
$ct = fn(string $k) => isset($errTask[$k]) ? 'invalid' : '';
$planLabel = fn(array $p) => '#' . (int) $p['id'] . ' ' . $p['farm_name'] . ' – ' . $p['crop_name'] . ' (' . $p['season'] . ')';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('calendar', 28) ?></span><div><h1>Plans de plantation</h1><p>Quoi planter, sur quelle ferme et à quelle période, avec les tâches à faire.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if (!$farms || !$crops): ?><p class="note">Il faut au moins une ferme et une culture dans la base avant de créer un plan (voir database/planting_test_data.sql pour des données de test).</p><?php endif; ?>

<!-- ===================== PLANS : formulaire ===================== -->
<section class="card tcard">
  <div class="tcard-head"><h2><?= $editPlan ? 'Modifier le plan #' . (int) $editPlan['id'] : 'Ajouter un plan de plantation' ?></h2>
    <?php if ($editPlan): ?><a class="btn-sec" href="<?= e(url('admin-planting')) ?>">Annuler</a><?php endif; ?></div>
  <form class="bform" method="post" action="<?= e(url('admin-planting')) ?>" data-validate data-plan-form novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="<?= $editPlan ? 'plan_update' : 'plan_create' ?>">
    <?php if ($editPlan): ?><input type="hidden" name="id" value="<?= (int) $editPlan['id'] ?>"><?php endif; ?>

    <label>Ferme<select name="farm_id" required data-label="La ferme" class="<?= $cp('farm_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($farms as $f): ?><option value="<?= (int) $f['id'] ?>" <?= (int) $fp('farm_id') === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?>
    </select><?= $ep('farm_id') ?></label>

    <label>Culture<select name="crop_id" required data-label="La culture" class="<?= $cp('crop_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $fp('crop_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select><?= $ep('crop_id') ?></label>

    <label>Saison<select name="season" required data-label="La saison" class="<?= $cp('season') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($seasons as $s): ?><option value="<?= e($s) ?>" <?= $fp('season') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $ep('season') ?></label>

    <label>Date de début<input type="date" name="start_date" value="<?= e((string) $fp('start_date')) ?>" required data-label="La date de début" class="<?= $cp('start_date') ?>"><?= $ep('start_date') ?></label>
    <label>Date de fin<input type="date" name="end_date" value="<?= e((string) $fp('end_date')) ?>" required data-label="La date de fin" class="<?= $cp('end_date') ?>"><?= $ep('end_date') ?></label>

    <div class="full"><button class="btn-add" type="submit"><?= $editPlan ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>

<!-- ===================== PLANS : liste ===================== -->
<section class="card tcard alt">
  <div class="tcard-head"><h2>Liste des plans (<?= count($plans) ?>)</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Ferme</th><th>Culture</th><th>Saison</th><th>Début</th><th>Fin</th><th>Avancement</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($plans as $p):
      $tot = (int) $p['tasks_total']; $dn = (int) $p['tasks_done']; $pct = $tot ? (int) round($dn * 100 / $tot) : 0; ?>
      <tr>
        <td><?= (int) $p['id'] ?></td>
        <td><?= e($p['farm_name']) ?></td>
        <td><?= e($p['crop_name']) ?></td>
        <td><?= e($p['season']) ?></td>
        <td><?= e((string) $p['start_date']) ?></td>
        <td><?= e((string) $p['end_date']) ?></td>
        <td><?= $tot ? $dn . '/' . $tot . ' (' . $pct . ' %)' : 'Aucune tâche' ?></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-planting&edit_plan=' . (int) $p['id'])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-planting')) ?>" data-confirm="Supprimer ce plan et ses <?= $tot ?> tâche(s) ?"><?= csrfField() ?>
            <input type="hidden" name="action" value="plan_delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$plans): ?><tr><td colspan="8">Aucun plan de plantation.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<!-- ===================== TÂCHES : formulaire ===================== -->
<section class="card tcard">
  <div class="tcard-head"><h2><?= $editTask ? 'Modifier la tâche #' . (int) $editTask['id'] : 'Ajouter une tâche' ?></h2>
    <?php if ($editTask): ?><a class="btn-sec" href="<?= e(url('admin-planting')) ?>">Annuler</a><?php endif; ?></div>
  <form class="bform" method="post" action="<?= e(url('admin-planting')) ?>" data-validate data-task-form novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="<?= $editTask ? 'task_update' : 'task_create' ?>">
    <?php if ($editTask): ?><input type="hidden" name="id" value="<?= (int) $editTask['id'] ?>"><?php endif; ?>

    <label>Plan<select name="plan_id" required data-label="Le plan" class="<?= $ct('plan_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>" data-start="<?= e((string) $p['start_date']) ?>" data-end="<?= e((string) $p['end_date']) ?>" <?= (int) $ft('plan_id') === (int) $p['id'] ? 'selected' : '' ?>><?= e($planLabel($p)) ?></option><?php endforeach; ?>
    </select><?= $et('plan_id') ?></label>

    <label>Titre de la tâche<input name="title" value="<?= e((string) $ft('title')) ?>" required data-label="Le titre" data-min="3" data-max="120" class="<?= $ct('title') ?>"><?= $et('title') ?></label>
    <label>Échéance<input type="date" name="due_date" value="<?= e((string) $ft('due_date')) ?>" required data-label="L’échéance" class="<?= $ct('due_date') ?>"><?= $et('due_date') ?></label>
    <label>Terminée ?<input type="checkbox" name="done" value="1" style="width:auto;display:block" <?= !empty($ft('done')) ? 'checked' : '' ?>></label>

    <div class="full"><button class="btn-add" type="submit"><?= $editTask ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>

<!-- ===================== TÂCHES : liste ===================== -->
<section class="card tcard alt">
  <div class="tcard-head"><h2>Liste des tâches (<?= count($tasks) ?>)</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Plan</th><th>Titre</th><th>Échéance</th><th>Terminée</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($tasks as $t): ?>
      <tr>
        <td><?= (int) $t['id'] ?></td>
        <td><?= e('#' . (int) $t['plan_id'] . ' ' . $t['farm_name'] . ' – ' . $t['crop_name']) ?></td>
        <td><?= e($t['title']) ?></td>
        <td><?= e((string) $t['due_date']) ?></td>
        <td>
          <?= chip($t['done'] ? 'Oui' : 'Non') ?>
          <form class="inline-form" method="post" action="<?= e(url('admin-planting')) ?>"><?= csrfField() ?>
            <input type="hidden" name="action" value="task_toggle"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
            <button class="act link-btn" type="submit"><?= $t['done'] ? 'Remettre à faire' : 'Terminer' ?></button>
          </form>
        </td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-planting&edit_task=' . (int) $t['id'])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-planting')) ?>" data-confirm="Supprimer la tâche « <?= e($t['title']) ?> » ?"><?= csrfField() ?>
            <input type="hidden" name="action" value="task_delete"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$tasks): ?><tr><td colspan="6">Aucune tâche.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<script src="<?= asset('js/validate.js') ?>"></script>
<script src="<?= asset('js/planting.js') ?>"></script>
