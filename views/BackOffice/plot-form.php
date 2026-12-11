<?php
// Ajouter (sans ?id=, ou avec ?farm=ID pour présélectionner la ferme) ou modifier (?id=3) une parcelle.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';
require_once __DIR__ . '/../../controllers/PlotController.php';
require_once __DIR__ . '/../../controllers/CropController.php';

requireRole('Administrateur');
$plotC = new PlotController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $farms = (new FarmController())->getAllFarms();
    $crops = (new CropController())->getAllCrops();
    if ($id !== null) {
        $edit = $plotC->getPlotById($id);
        if (!$edit) { flash('err', 'Parcelle introuvable.'); redirect('admin-plots'); }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-plot-form', $id ? ['id' => $id] : []); }
        $d = $plotC->cleanInput($_POST);
        $errors = $plotC->validate($d, $id);   // validation PHP (la même que le JS)
        if (!$errors) {
            $plot = $plotC->makePlot($d);
            if ($id === null) { $plotC->addPlot($plot); flash('ok', 'Parcelle créée.'); }
            else              { $plotC->updatePlot($plot, $id); flash('ok', 'Parcelle modifiée.'); }
            redirect('admin-plots', ['farm' => $d['farm_id']]);   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $farms = $farms ?? []; $crops = $crops ?? [];
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}

$preFarm = isset($_GET['farm']) ? (int) $_GET['farm'] : 0;
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'farm_id' && $preFarm ? $preFarm : ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une parcelle | AQUINTIQ'; $currentPage = 'admin-farms';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('farm', 28) ?></span><div><h1><?= $edit ? 'Modifier la parcelle #' . (int) $edit['id'] : 'Ajouter une parcelle' ?></h1><p>Tous les champs sont vérifiés en JavaScript puis en PHP.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouvelle parcelle' ?></h2>
    <a class="btn-sec" href="<?= e(url('admin-plots')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-plot-form', $edit ? ['id' => (int) $edit['id']] : ($preFarm ? ['farm' => $preFarm] : []))) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Ferme<select name="farm_id" required data-label="La ferme" class="<?= $cls('farm_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($farms as $fm): ?><option value="<?= (int) $fm['id'] ?>" <?= (int) $f('farm_id') === (int) $fm['id'] ? 'selected' : '' ?>><?= e($fm['name']) ?> (<?= e((string) $fm['area_ha']) ?> ha)</option><?php endforeach; ?>
    </select><?= $err('farm_id') ?></label>
    <label>Nom de la parcelle<input name="label" value="<?= e((string) $f('label')) ?>" required data-label="Le nom de la parcelle" data-max="40" class="<?= $cls('label') ?>"><?= $err('label') ?></label>
    <label>Surface (ha)<input name="area_ha" inputmode="decimal" value="<?= e((string) $f('area_ha')) ?>" required data-label="La surface" data-type="number" data-minval="0.01" data-maxval="100000" class="<?= $cls('area_ha') ?>"><?= $err('area_ha') ?></label>
    <label>Culture (facultatif)<select name="crop_id" class="<?= $cls('crop_id') ?>">
      <option value="">— Aucune —</option>
      <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $f('crop_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select><?= $err('crop_id') ?></label>
    <label>Humidité du sol, % (facultatif)<input name="soil_moisture" inputmode="numeric" value="<?= e((string) $f('soil_moisture')) ?>" data-label="L’humidité" data-type="number" data-int data-minval="0" data-maxval="100" class="<?= $cls('soil_moisture') ?>"><?= $err('soil_moisture') ?></label>
    <label>Type de sol (facultatif)<select name="soil_type" class="<?= $cls('soil_type') ?>">
      <option value="">— Non précisé —</option>
      <?php foreach (Plot::SOIL_TYPES as $s): ?><option value="<?= e($s) ?>" <?= (string) $f('soil_type') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $err('soil_type') ?></label>
    <label>Irrigation (facultatif)<select name="irrigation_type" class="<?= $cls('irrigation_type') ?>">
      <option value="">— Non précisée —</option>
      <?php foreach (Plot::IRRIGATION_TYPES as $s): ?><option value="<?= e($s) ?>" <?= (string) $f('irrigation_type') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $err('irrigation_type') ?></label>
    <label>pH du sol, 0 à 14 (facultatif)<input name="ph" inputmode="decimal" value="<?= e((string) $f('ph')) ?>" data-label="Le pH" data-type="number" data-minval="0" data-maxval="14" class="<?= $cls('ph') ?>"><?= $err('ph') ?></label>
    <label>Date de plantation (facultatif)<input type="date" name="planting_date" value="<?= e((string) $f('planting_date')) ?>" class="<?= $cls('planting_date') ?>"><?= $err('planting_date') ?></label>
    <label>Remarques (facultatif)<input name="notes" value="<?= e((string) $f('notes')) ?>" data-label="Les remarques" data-max="255" class="<?= $cls('notes') ?>"><?= $err('notes') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
