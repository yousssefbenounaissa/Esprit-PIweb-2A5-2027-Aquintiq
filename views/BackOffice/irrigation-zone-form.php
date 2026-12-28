<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une zone d'irrigation (Back Office : toutes les fermes).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation.php';
require_once __DIR__ . '/../../controllers/IrrigationZoneController.php';

requireRole('Administrateur');
$zC = new IrrigationZoneController();
$errors = []; $edit = null; $d = []; $farms = $plots = $crops = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $farms = (new FarmController())->getAllFarms(); $plots = (new PlotController())->getPlotsWithDetails(); $crops = (new CropController())->getAllCrops();
    if ($id !== null) { $edit = $zC->getZoneById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-irrigation-zone-form', $id ? ['id' => $id] : []); }
        $d = $zC->cleanInput($_POST);
        $errors = $zC->validate($d, $id);
        if (!$errors) {
            $zone = $zC->makeZone($d);
            if ($id === null) { $zC->addZone($zone); flash('ok', 'Zone créée.'); } else { $zC->updateZone($zone, $id); flash('ok', 'Zone modifiée.'); }
            redirect('admin-irrigation', ['farm' => (int) $d['farm_id']]);
        }
    }
} catch (PDOException $e) {
    $errors['form'] = irrDbError($e);
}
$defaults = ['min_moisture' => '40', 'target_moisture' => '60', 'max_moisture' => '80', 'max_duration_min' => '60', 'soil_moisture' => '50', 'farm_id' => isset($_GET['farm']) ? (string) (int) $_GET['farm'] : ''];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une zone | AQUINTIQ'; $currentPage = 'admin-irrigation';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier la zone #' . (int) $edit['id'] : 'Ajouter une zone d’irrigation' ?></h2><a class="btn-sec" href="<?= e(url('admin-irrigation')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-irrigation-zone-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-zone-form novalidate>
    <?= csrfField() ?>
    <label>Ferme<select name="farm_id" required data-label="La ferme" class="<?= $cls('farm_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($farms as $fa): ?><option value="<?= (int) $fa['id'] ?>" <?= (string) $f('farm_id') === (string) $fa['id'] ? 'selected' : '' ?>><?= e($fa['name']) ?></option><?php endforeach; ?></select><?= $err('farm_id') ?></label>
    <label>Parcelle (facultatif)<select name="plot_id" class="<?= $cls('plot_id') ?>"><option value="">— Aucune —</option>
      <?php foreach ($plots as $pl): ?><option value="<?= (int) $pl['id'] ?>" data-farm="<?= (int) $pl['farm_id'] ?>" data-crop="<?= (int) $pl['crop_id'] ?>" data-area="<?= e((string) round((float) $pl['area_ha'] * 10000)) ?>" data-label="<?= e($pl['label']) ?>" <?= (string) $f('plot_id') === (string) $pl['id'] ? 'selected' : '' ?>><?= e($pl['label']) ?><?= $pl['crop_name'] ? ' – ' . e($pl['crop_name']) : '' ?></option><?php endforeach; ?></select><?= $err('plot_id') ?></label>
    <label>Nom de la zone<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="60" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Culture<select name="crop_id" class="<?= $cls('crop_id') ?>"><option value="">— Non précisée —</option>
      <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) $f('crop_id') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= $err('crop_id') ?></label>
    <label>Surface (m²)<input name="area_m2" inputmode="decimal" value="<?= e((string) $f('area_m2')) ?>" required data-label="La surface" data-type="number" data-minval="1" data-maxval="10000000" class="<?= $cls('area_m2') ?>"><?= $err('area_m2') ?></label>
    <label>Humidité minimale (%)<input name="min_moisture" inputmode="numeric" value="<?= e((string) $f('min_moisture')) ?>" required data-label="Le minimum" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('min_moisture') ?>"><?= $err('min_moisture') ?></label>
    <label>Humidité cible (%)<input name="target_moisture" inputmode="numeric" value="<?= e((string) $f('target_moisture')) ?>" required data-label="La cible" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('target_moisture') ?>"><?= $err('target_moisture') ?></label>
    <label>Humidité maximale (%)<input name="max_moisture" inputmode="numeric" value="<?= e((string) $f('max_moisture')) ?>" required data-label="Le maximum" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('max_moisture') ?>"><?= $err('max_moisture') ?></label>
    <label>Durée maximale (min)<input name="max_duration_min" inputmode="numeric" value="<?= e((string) $f('max_duration_min')) ?>" required data-label="La durée maximale" data-type="number" data-minval="1" data-maxval="240" class="<?= $cls('max_duration_min') ?>"><?= $err('max_duration_min') ?></label>
    <label>Humidité actuelle (%)<input name="soil_moisture" inputmode="numeric" value="<?= e((string) $f('soil_moisture')) ?>" required data-label="L’humidité actuelle" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('soil_moisture') ?>"><?= $err('soil_moisture') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
