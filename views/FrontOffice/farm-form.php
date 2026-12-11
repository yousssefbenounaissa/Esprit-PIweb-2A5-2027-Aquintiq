<?php
// L'agriculteur ajoute (sans ?id=) ou modifie (?id=3) SA ferme : même page, comme activite-form.php chez le prof.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';

$me = requireAuth();
if (($me['role'] ?? '') === 'Administrateur') redirect('admin-farm-form', isset($_GET['id']) ? ['id' => (int) $_GET['id']] : []);
if (($me['role'] ?? '') !== 'Agriculteur') forbidden();
$farmC = new FarmController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    if ($id !== null) {
        $edit = $farmC->getFarmById($id);
        if (!$edit || !$farmC->canManage($edit, $me)) forbidden();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('farm-form', $id ? ['id' => $id] : []); }
        $d = $farmC->cleanInput($_POST);
        $d['owner_id'] = (int) $me['id'];                                        // le propriétaire, c'est toujours l'agriculteur connecté
        $d['technician_id'] = $edit ? (int) ($edit['technician_id'] ?? 0) : 0;  // le technicien principal est affecté par l'administrateur
        $errors = $farmC->validate($d, $id);
        if (!$errors) {
            $farm = $farmC->makeFarm($d);
            if ($id === null) { $newId = $farmC->addFarm($farm); flash('ok', 'Ferme créée : ajoutez maintenant ses parcelles.'); redirect('farm', ['id' => $newId]); }
            $farmC->updateFarm($farm, $id); flash('ok', 'Ferme modifiée.'); redirect('farm', ['id' => $id]);
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = ($edit ? 'Modifier ma ferme' : 'Ajouter une ferme') . ' | AQUINTIQ'; $currentPage = 'farms';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('farm', 40) ?></span><h1><?= $edit ? 'Modifier ma ferme' : 'Ajouter une ferme' ?></h1></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('farm-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom de la ferme<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <div class="row2">
      <label>Région<input name="region" value="<?= e((string) $f('region')) ?>" data-label="La région" data-max="60" class="<?= $cls('region') ?>"><?= $err('region') ?></label>
      <label>Superficie (ha)<input name="area_ha" inputmode="decimal" value="<?= e((string) $f('area_ha')) ?>" required data-label="La superficie" data-type="number" data-minval="0.01" data-maxval="100000" class="<?= $cls('area_ha') ?>"><?= $err('area_ha') ?></label>
    </div>
    <label>Source d’eau (facultatif)<select name="water_source" class="<?= $cls('water_source') ?>">
      <option value="">— Non précisée —</option>
      <?php foreach (Farm::WATER_SOURCES as $w): ?><option value="<?= e($w) ?>" <?= (string) $f('water_source') === $w ? 'selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?>
    </select><?= $err('water_source') ?></label>
    <label>Description (facultatif)<input name="description" value="<?= e((string) $f('description')) ?>" data-label="La description" data-max="255" class="<?= $cls('description') ?>"><?= $err('description') ?></label>
    <?php require __DIR__ . '/../../includes/farm-map.php'; ?>
    <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Créer la ferme' ?></button>
    <a class="btn-sec" href="<?= e($edit ? url('farm', ['id' => (int) $edit['id']]) : url('farms')) ?>">Annuler</a>
  </form>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script>'
    . '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">'
    . '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script src="' . asset('js/farm-map.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
