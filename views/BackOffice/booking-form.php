<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une réservation (Back Office : dates passées autorisées, tous statuts).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';
require_once __DIR__ . '/../../controllers/UserController.php';

requireRole('Administrateur');
$bkC = new BookingController();
$errors = []; $edit = null; $d = []; $users = []; $allItems = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $users = (new UserController())->getAllUsers();
    $allItems = (new EquipmentController())->getAllEquipments();
    if ($id !== null) { $edit = $bkC->getBookingById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-booking-form', $id ? ['id' => $id] : []); }
        $d = $bkC->cleanInput($_POST);
        $errors = $bkC->validate($d, (int) $id, false);
        if (!$errors) {
            $b = $bkC->makeBooking($d);
            if ($id === null) { $bkC->addBooking($b); flash('ok', 'Réservation ajoutée.'); }
            else              { $bkC->updateBooking($b, $id); flash('ok', 'Réservation modifiée.'); }
            redirect('admin-equipment');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'status' ? 'En attente' : ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une réservation | AQUINTIQ'; $currentPage = 'admin-equipment';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier la réservation #' . (int) $edit['id'] : 'Ajouter une réservation' ?></h2><a class="btn-sec" href="<?= e(url('admin-equipment')) ?>#bookings">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-booking-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-eq-validate data-booking novalidate>
    <?= csrfField() ?>
    <label>Équipement<select name="equipment_id" required data-label="L’équipement" data-rate-source class="<?= $cls('equipment_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($allItems as $it): ?><option value="<?= (int) $it['id'] ?>" data-rate="<?= e((string) $it['daily_rate_dt']) ?>" data-owner="<?= (int) $it['owner_id'] ?>" <?= (int) $f('equipment_id') === (int) $it['id'] ? 'selected' : '' ?>><?= e($it['name']) ?> (<?= e($it['owner_name']) ?>)</option><?php endforeach; ?></select><?= $err('equipment_id') ?></label>
    <label>Locataire<select name="renter_id" required data-label="Le locataire" data-not-owner class="<?= $cls('renter_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $f('renter_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select><?= $err('renter_id') ?></label>
    <label>Du<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" required data-label="La date de début" data-type="date" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
    <label>Au<input type="date" name="end_date" value="<?= e((string) $f('end_date')) ?>" required data-label="La date de fin" data-type="date" data-after="start_date" data-max-days="<?= Booking::MAX_DAYS ?>" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('status') ?>">
      <?php foreach (Booking::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('status') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button><span class="eq-total" data-total></span></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
