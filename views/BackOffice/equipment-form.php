<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un équipement, pour n'importe quel propriétaire (Back Office).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';
require_once __DIR__ . '/../../controllers/UserController.php';

requireRole('Administrateur');
$eqC = new EquipmentController();
$errors = []; $edit = null; $d = []; $users = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $users = (new UserController())->getAllUsers();
    if ($id !== null) { $edit = $eqC->getEquipmentById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-equipment-form', $id ? ['id' => $id] : []); }
        $d = $eqC->cleanInput($_POST);
        $d['owner_id'] = (int) ($_POST['owner_id'] ?? 0);
        $errors = $eqC->validate($d);
        if (!$d['owner_id'] || !(new UserController())->getUserById($d['owner_id'])) $errors['owner_id'] = 'Propriétaire introuvable.';
        if (!$errors && ($msg = $eqC->maintenanceError($edit, $d['status'], BookingController::today()))) $errors['status'] = $msg;
        $oldPhoto = $edit['photo'] ?? null; $photo = $oldPhoto;
        if (!$errors) {
            try { $photo = $eqC->resolveImage($_FILES['photo'] ?? null, !empty($_POST['remove_image']), $oldPhoto); }
            catch (RuntimeException $ex) { $errors['photo'] = $ex->getMessage(); }
        }
        if (!$errors) {
            $eq = $eqC->makeEquipment($d, $d['owner_id'], $photo);
            try {
                if ($id === null) { $eqC->addEquipment($eq); flash('ok', 'Équipement ajouté.'); }
                else              { $eqC->updateEquipment($eq, $id); flash('ok', 'Équipement modifié.'); }
            } catch (PDOException $ex) { if ($photo !== $oldPhoto) $eqC->deleteImage($photo); throw $ex; }
            if ($photo !== $oldPhoto) $eqC->deleteImage($oldPhoto);
            redirect('admin-equipment');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'status' ? 'Disponible' : ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un équipement | AQUINTIQ'; $currentPage = 'admin-equipment';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier l’équipement #' . (int) $edit['id'] : 'Ajouter un équipement' ?></h2><a class="btn-sec" href="<?= e(url('admin-equipment')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-equipment-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" enctype="multipart/form-data" data-eq-validate novalidate>
    <?= csrfField() ?>
    <label>Nom<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" data-type="name" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Type<select name="type" required data-label="Le type" class="<?= $cls('type') ?>"><option value="">— Choisir —</option>
      <?php foreach (Equipment::TYPES as $t): ?><option <?= $f('type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select><?= $err('type') ?></label>
    <label>Prix par jour (DT)<input name="daily_rate_dt" inputmode="decimal" value="<?= e((string) $f('daily_rate_dt')) ?>" required data-label="Le prix" data-type="money" data-num-max="<?= Equipment::MAX_RATE ?>" class="<?= $cls('daily_rate_dt') ?>"><?= $err('daily_rate_dt') ?></label>
    <label>Propriétaire<select name="owner_id" required data-label="Le propriétaire" class="<?= $cls('owner_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $f('owner_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select><?= $err('owner_id') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('status') ?>">
      <?php foreach (Equipment::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('status') ?></label>
    <label class="eq-file">Photo (facultatif)
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="<?= $cls('photo') ?>"><?= $err('photo') ?>
      <small class="eq-hint">JPG, PNG ou WebP, 2 Mo maximum.</small></label>
    <?php if (!empty($edit['photo'])): ?><div class="eq-curimg"><?= equipmentPhoto($edit) ?> <label class="eq-check"><input type="checkbox" name="remove_image" value="1"> Retirer la photo actuelle</label></div><?php endif; ?>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
