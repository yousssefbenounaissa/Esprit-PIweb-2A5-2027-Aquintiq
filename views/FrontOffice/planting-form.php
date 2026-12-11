<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un plan de plantation : on choisit SA ferme puis une parcelle de cette ferme ; la culture vient de la parcelle.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PlantingPlanController.php';

$me = requireAuth();
if (!in_array($me['role'] ?? '', ['Agriculteur', 'Technicien', 'Administrateur'], true)) forbidden();
$pC = new PlantingPlanController();
$errors = []; $edit = null; $d = []; $farms = $plots = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $farms = $pC->planningFarms($me);
    $plots = (new PlotController())->getPlotsWithDetails(null, array_map('intval', array_column($farms, 'id')));
    if ($id !== null) {
        $edit = $pC->getPlantingPlanById($id);
        if (!$edit || !$pC->canFollow($edit, $me)) notFound();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('planting-form', $id ? ['id' => $id] : []); }
        $d = $pC->cleanInput($_POST);
        $d['plot_id'] = trim((string) ($_POST['plot_id'] ?? ''));
        $farmOk = ctype_digit($d['farm_id']) && in_array((int) $d['farm_id'], array_map('intval', array_column($farms, 'id')), true);
        if (!$farmOk) $errors['farm_id'] = 'Choisissez une de vos fermes.';
        else {
            [$cropId, $perr] = $pC->cropFromPlot($d['plot_id'], (int) $d['farm_id']);
            if ($perr) $errors['plot_id'] = $perr; else $d['crop_id'] = $cropId;
        }
        if (!$errors) $errors = $pC->validate($d, (int) $id);
        if (!$errors) {
            $plan = $pC->makePlan($d);
            if ($id === null) { $pC->addPlantingPlan($plan); flash('ok', 'Plan de plantation créé.'); }
            else              { $pC->updatePlantingPlan($plan, $id); flash('ok', 'Plan de plantation modifié.'); }
            redirect('planting');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
// Parcelle présélectionnée en modification : celle de la ferme qui porte la même culture
$selPlot = $d['plot_id'] ?? '';
if ($selPlot === '' && $edit) foreach ($plots as $pl) if ((int) $pl['farm_id'] === (int) $edit['farm_id'] && (int) $pl['crop_id'] === (int) $edit['crop_id']) { $selPlot = (string) $pl['id']; break; }
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = ($edit ? 'Modifier le plan' : 'Nouveau plan de plantation') . ' | AQUINTIQ'; $currentPage = 'planting';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('calendar', 40) ?></span><h1><?= $edit ? 'Modifier le plan' : 'Nouveau plan de plantation' ?></h1><p class="lead">Choisissez votre ferme et une parcelle : la culture est celle de la parcelle.</p></div></header>
<section class="wrap">
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <?php if (!$farms): ?><p class="pl-empty">Vous n’avez pas encore de ferme. <a href="<?= e(url('farm-form')) ?>">Ajoutez une ferme</a> et ses parcelles d’abord.</p>
  <?php else: ?>
  <form class="form" method="post" action="<?= e(url('planting-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-plan-form data-plot-form novalidate>
    <?= csrfField() ?>
    <label>Ferme<select name="farm_id" required data-label="La ferme" class="<?= $cls('farm_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($farms as $fa): ?><option value="<?= (int) $fa['id'] ?>" <?= (string) $f('farm_id') === (string) $fa['id'] ? 'selected' : '' ?>><?= e($fa['name']) ?></option><?php endforeach; ?></select><?= $err('farm_id') ?></label>
    <label>Parcelle<select name="plot_id" required data-label="La parcelle" class="<?= $cls('plot_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($plots as $pl): ?><option value="<?= (int) $pl['id'] ?>" data-farm="<?= (int) $pl['farm_id'] ?>" data-crop="<?= e((string) ($pl['crop_name'] ?? '')) ?>" <?= $selPlot === (string) $pl['id'] ? 'selected' : '' ?>><?= e($pl['label']) ?><?= $pl['crop_name'] ? ' – ' . e($pl['crop_name']) : ' (sans culture)' ?></option><?php endforeach; ?></select><?= $err('plot_id') ?>
      <small class="pl-meta" data-plot-crop></small></label>
    <label>Saison<select name="season" required data-label="La saison" class="<?= $cls('season') ?>"><option value="">— Choisir —</option>
      <?php foreach (PlantingPlan::SEASONS as $s): ?><option <?= $f('season') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('season') ?></label>
    <div class="row2">
      <label>Date de début<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" required data-label="La date de début" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
      <label>Date de fin<input type="date" name="end_date" value="<?= e((string) $f('end_date')) ?>" required data-label="La date de fin" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
    </div>
    <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Créer le plan' ?></button>
    <a class="btn-sec" href="<?= e(url('planting')) ?>">Annuler</a>
  </form>
  <?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/planting.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
