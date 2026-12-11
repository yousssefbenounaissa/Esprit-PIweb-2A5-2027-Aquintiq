<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un plan de plantation.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlantingPlanController.php';

requireRole('Administrateur');
$pC = new PlantingPlanController();
$errors = []; $edit = null; $d = []; $farms = $crops = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $farms = (new FarmController())->getAllFarms(); $crops = (new CropController())->getAllCrops();
    if ($id !== null) { $edit = $pC->getPlantingPlanById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-planting-plan-form', $id ? ['id' => $id] : []); }
        $d = $pC->cleanInput($_POST);
        $errors = $pC->validate($d, (int) $id);
        if (!$errors) {
            $plan = $pC->makePlan($d);
            if ($id === null) { $pC->addPlantingPlan($plan); flash('ok', 'Plan de plantation créé.'); }
            else              { $pC->updatePlantingPlan($plan, $id); flash('ok', 'Plan de plantation modifié.'); }
            redirect('admin-planting');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un plan | AQUINTIQ'; $currentPage = 'admin-planting';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<?php if (!$farms || !$crops): ?><p class="note">Il faut au moins une ferme et une culture avant de créer un plan.</p><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier le plan #' . (int) $edit['id'] : 'Ajouter un plan de plantation' ?></h2><a class="btn-sec" href="<?= e(url('admin-planting')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-planting-plan-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-plan-form novalidate>
    <?= csrfField() ?>
    <label>Ferme<select name="farm_id" required data-label="La ferme" class="<?= $cls('farm_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($farms as $fa): ?><option value="<?= (int) $fa['id'] ?>" <?= (string) $f('farm_id') === (string) $fa['id'] ? 'selected' : '' ?>><?= e($fa['name']) ?></option><?php endforeach; ?></select><?= $err('farm_id') ?></label>
    <label>Culture<select name="crop_id" required data-label="La culture" class="<?= $cls('crop_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) $f('crop_id') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= $err('crop_id') ?></label>
    <label>Saison<select name="season" required data-label="La saison" class="<?= $cls('season') ?>"><option value="">— Choisir —</option>
      <?php foreach (PlantingPlan::SEASONS as $s): ?><option <?= $f('season') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('season') ?></label>
    <label>Date de début<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" required data-label="La date de début" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
    <label>Date de fin<input type="date" name="end_date" value="<?= e((string) $f('end_date')) ?>" required data-label="La date de fin" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/planting.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
