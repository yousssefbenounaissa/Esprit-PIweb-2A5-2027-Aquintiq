<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une zone d'irrigation. On choisit sa ferme, puis éventuellement une parcelle (la culture et la surface sont proposées).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess();
$zC = new IrrigationZoneController();
$errors = []; $edit = null; $d = []; $farms = $plots = $crops = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $farms = $zC->farmsFor($me); $farmIds = array_map('intval', array_column($farms, 'id'));
    $plots = (new PlotController())->getPlotsWithDetails(null, $farmIds); $crops = (new CropController())->getAllCrops();
    if ($id !== null) { $edit = $zC->getZoneById($id); if (!$edit || !$zC->canUse($edit, $me)) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('irrigation-zone-form', $id ? ['id' => $id] : []); }
        $d = $zC->cleanInput($_POST);
        $errors = !in_array((int) $d['farm_id'], $farmIds, true) ? ['farm_id' => 'Choisissez une de vos fermes.'] : $zC->validate($d, $id);
        if (!$errors) {
            $zone = $zC->makeZone($d);
            if ($id === null) { $zC->addZone($zone); flash('ok', 'Zone créée.'); } else { $zC->updateZone($zone, $id); flash('ok', 'Zone modifiée.'); }
            redirect('irrigation-zones', ['farm' => (int) $d['farm_id']]);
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
$title = ($edit ? 'Modifier la zone' : 'Nouvelle zone') . ' | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1><?= $edit ? 'Modifier la zone' : 'Nouvelle zone d’irrigation' ?></h1></div></header>
<section class="wrap ir">
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <?php if (!$farms): ?><p class="pl-empty">Vous n’avez pas encore de ferme. <a href="<?= e(url('farm-form')) ?>">Ajoutez une ferme</a> d’abord.</p>
  <?php else: ?>
  <form class="form" method="post" action="<?= e(url('irrigation-zone-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-zone-form novalidate>
    <?= csrfField() ?>
    <label>Ferme<select name="farm_id" required data-label="La ferme" class="<?= $cls('farm_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($farms as $fa): ?><option value="<?= (int) $fa['id'] ?>" <?= (string) $f('farm_id') === (string) $fa['id'] ? 'selected' : '' ?>><?= e($fa['name']) ?></option><?php endforeach; ?></select><?= $err('farm_id') ?></label>
    <label>Parcelle (facultatif)<select name="plot_id" class="<?= $cls('plot_id') ?>"><option value="">— Aucune —</option>
      <?php foreach ($plots as $pl): ?><option value="<?= (int) $pl['id'] ?>" data-farm="<?= (int) $pl['farm_id'] ?>" data-crop="<?= (int) $pl['crop_id'] ?>" data-area="<?= e((string) round((float) $pl['area_ha'] * 10000)) ?>" data-label="<?= e($pl['label']) ?>" <?= (string) $f('plot_id') === (string) $pl['id'] ? 'selected' : '' ?>><?= e($pl['label']) ?><?= $pl['crop_name'] ? ' – ' . e($pl['crop_name']) : '' ?></option><?php endforeach; ?></select><?= $err('plot_id') ?>
      <small class="pl-meta">La culture et la surface de la parcelle sont proposées automatiquement.</small></label>
    <label>Nom de la zone<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="60" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <div class="row2">
      <label>Culture<select name="crop_id" class="<?= $cls('crop_id') ?>"><option value="">— Non précisée —</option>
        <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (string) $f('crop_id') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= $err('crop_id') ?></label>
      <label>Surface (m²)<input name="area_m2" inputmode="decimal" value="<?= e((string) $f('area_m2')) ?>" required data-label="La surface" data-type="number" data-minval="1" data-maxval="10000000" class="<?= $cls('area_m2') ?>"><?= $err('area_m2') ?></label>
    </div>
    <div class="row3">
      <label>Humidité minimale (%)<input name="min_moisture" inputmode="numeric" value="<?= e((string) $f('min_moisture')) ?>" required data-label="Le minimum" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('min_moisture') ?>"><?= $err('min_moisture') ?></label>
      <label>Humidité cible (%)<input name="target_moisture" inputmode="numeric" value="<?= e((string) $f('target_moisture')) ?>" required data-label="La cible" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('target_moisture') ?>"><?= $err('target_moisture') ?></label>
      <label>Humidité maximale (%)<input name="max_moisture" inputmode="numeric" value="<?= e((string) $f('max_moisture')) ?>" required data-label="Le maximum" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('max_moisture') ?>"><?= $err('max_moisture') ?></label>
    </div>
    <div class="row2">
      <label>Durée maximale d’un arrosage (min)<input name="max_duration_min" inputmode="numeric" value="<?= e((string) $f('max_duration_min')) ?>" required data-label="La durée maximale" data-type="number" data-minval="1" data-maxval="240" class="<?= $cls('max_duration_min') ?>"><?= $err('max_duration_min') ?></label>
      <label>Humidité actuelle du sol (%)<input name="soil_moisture" inputmode="numeric" value="<?= e((string) $f('soil_moisture')) ?>" required data-label="L’humidité actuelle" data-type="number" data-minval="0" data-maxval="100" class="<?= $cls('soil_moisture') ?>"><?= $err('soil_moisture') ?></label>
    </div>
    <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Créer la zone' ?></button>
    <a class="btn-sec" href="<?= e(url('irrigation-zones', $f('farm_id') !== '' ? ['farm' => (int) $f('farm_id')] : [])) ?>">Annuler</a>
  </form>
  <?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
