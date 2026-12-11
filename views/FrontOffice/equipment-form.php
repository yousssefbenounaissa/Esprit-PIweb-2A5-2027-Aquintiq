<?php
// Proposer (sans ?id=) ou modifier (?id=3) un de ses équipements : même page, comme activite-form.php chez le prof.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
$eqC = new EquipmentController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    if ($id !== null) {
        $edit = $eqC->getEquipmentById($id);
        if (!$edit) notFound();
        if ((int) $edit['owner_id'] !== (int) $me['id']) forbidden();   // on ne modifie que son propre matériel
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('equipment-form', $id ? ['id' => $id] : []); }
        $d = $eqC->cleanInput($_POST);
        $errors = $eqC->validate($d);
        if (!$errors && ($msg = $eqC->maintenanceError($edit, $d['status'], BookingController::today()))) $errors['status'] = $msg;
        $oldPhoto = $edit['photo'] ?? null; $photo = $oldPhoto;
        if (!$errors) {
            try { $photo = $eqC->resolveImage($_FILES['photo'] ?? null, !empty($_POST['remove_image']), $oldPhoto); }
            catch (RuntimeException $ex) { $errors['photo'] = $ex->getMessage(); }
        }
        if (!$errors) {
            $eq = $eqC->makeEquipment($d, (int) $me['id'], $photo);
            try {
                if ($id === null) { $eqC->addEquipment($eq); flash('ok', 'Équipement ajouté : les autres agriculteurs peuvent maintenant le réserver.'); }
                else              { $eqC->updateEquipment($eq, $id); flash('ok', 'Équipement modifié.'); }
            } catch (PDOException $ex) { if ($photo !== $oldPhoto) $eqC->deleteImage($photo); throw $ex; }
            if ($photo !== $oldPhoto) $eqC->deleteImage($oldPhoto);   // l'ancienne photo est remplacée
            redirect('equipment-mine');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'status' ? 'Disponible' : ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = ($edit ? 'Modifier' : 'Proposer') . ' un équipement | AQUINTIQ'; $currentPage = 'equipment'; $eqTab = 'mine';
require __DIR__ . '/includes/top.php';
require __DIR__ . '/includes/equipment-tabs.php';
?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <div class="eq-panel">
    <h2><?= $edit ? 'Modifier « ' . e($edit['name']) . ' »' : 'Proposer un équipement' ?></h2>
    <form class="form" method="post" action="<?= e(url('equipment-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" enctype="multipart/form-data" data-eq-validate novalidate>
      <?= csrfField() ?>
      <div class="row2">
        <label>Nom<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" data-type="name" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
        <label>Type<select name="type" required data-label="Le type" class="<?= $cls('type') ?>">
          <option value="">— Choisir —</option>
          <?php foreach (Equipment::TYPES as $t): ?><option <?= $f('type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select><?= $err('type') ?></label>
      </div>
      <div class="row2">
        <label>Prix par jour (DT)<input name="daily_rate_dt" inputmode="decimal" value="<?= e((string) $f('daily_rate_dt')) ?>" required data-label="Le prix" data-type="money" data-num-max="<?= Equipment::MAX_RATE ?>" class="<?= $cls('daily_rate_dt') ?>"><?= $err('daily_rate_dt') ?></label>
        <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('status') ?>">
          <?php foreach (Equipment::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select><?= $err('status') ?></label>
      </div>
      <label class="eq-file">Photo (facultatif)
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="<?= $cls('photo') ?>"><?= $err('photo') ?>
        <small class="eq-hint">JPG, PNG ou WebP, 2 Mo maximum.</small></label>
      <?php if (!empty($edit['photo'])): ?><div class="eq-curimg"><?= equipmentPhoto($edit) ?> <label class="eq-check"><input type="checkbox" name="remove_image" value="1"> Retirer la photo actuelle</label></div><?php endif; ?>
      <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button>
      <a class="btn-link" href="<?= e(url('equipment-mine')) ?>">Annuler</a>
    </form>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
