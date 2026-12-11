<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une tâche d'un plan de plantation.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlanTaskController.php';

requireRole('Administrateur');
$tC = new PlanTaskController();
$errors = []; $edit = null; $d = []; $plans = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $plans = (new PlantingPlanController())->getPlansWithDetails();
    if ($id !== null) { $edit = $tC->getPlanTaskById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-planting-task-form', $id ? ['id' => $id] : []); }
        $d = $tC->cleanInput($_POST);
        $errors = $tC->validate($d, (int) $id);
        if (!$errors) {
            $task = $tC->makeTask($d);
            if ($id === null) { $tC->addPlanTask($task); flash('ok', 'Tâche créée.'); }
            else              { $tC->updatePlanTask($task, $id); flash('ok', 'Tâche modifiée.'); }
            redirect('admin-planting');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$done = $d ? ($d['done'] === '1') : !empty($edit['done']);
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une tâche | AQUINTIQ'; $currentPage = 'admin-planting';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier la tâche #' . (int) $edit['id'] : 'Ajouter une tâche' ?></h2><a class="btn-sec" href="<?= e(url('admin-planting')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-planting-task-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-task-form novalidate>
    <?= csrfField() ?>
    <label>Plan<select name="plan_id" required data-label="Le plan" class="<?= $cls('plan_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>" data-start="<?= e((string) $p['start_date']) ?>" data-end="<?= e((string) $p['end_date']) ?>" <?= (string) $f('plan_id') === (string) $p['id'] ? 'selected' : '' ?>><?= e('#' . (int) $p['id'] . ' ' . $p['farm_name'] . ' – ' . $p['crop_name'] . ' (' . $p['season'] . ')') ?></option><?php endforeach; ?></select><?= $err('plan_id') ?></label>
    <label>Titre de la tâche<input name="title" value="<?= e((string) $f('title')) ?>" required data-label="Le titre" data-min="3" data-max="120" class="<?= $cls('title') ?>"><?= $err('title') ?></label>
    <label>Échéance<input type="date" name="due_date" value="<?= e((string) $f('due_date')) ?>" required data-label="L’échéance" class="<?= $cls('due_date') ?>"><?= $err('due_date') ?></label>
    <label>Terminée ?<input type="checkbox" name="done" value="1" style="width:auto;display:block" <?= $done ? 'checked' : '' ?>></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/planting.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
