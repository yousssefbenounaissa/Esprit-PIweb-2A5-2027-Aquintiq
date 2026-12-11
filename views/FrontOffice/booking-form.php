<?php
// Demander une location (?equipment=3) ou modifier sa demande en attente (?id=7).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
$eqC = new EquipmentController(); $bkC = new BookingController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    if ($id !== null) {
        $edit = $bkC->getBookingById($id);
        if (!$edit) notFound();
        if ((int) $edit['renter_id'] !== (int) $me['id'] || $edit['status'] !== 'En attente') forbidden();
        $eqId = (int) $edit['equipment_id'];
    } else {
        $eqId = (int) ($_GET['equipment'] ?? 0);
    }
    $eq = $eqC->getEquipmentById($eqId);
    if (!$eq) notFound();
    if ((int) $eq['owner_id'] === (int) $me['id']) { flash('err', 'Vous ne pouvez pas réserver votre propre équipement.'); redirect('equipment'); }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('booking-form', $id ? ['id' => $id] : ['equipment' => $eqId]); }
        $d = $bkC->cleanInput(['equipment_id' => $eqId, 'renter_id' => (int) $me['id'], 'start_date' => $_POST['start_date'] ?? '', 'end_date' => $_POST['end_date'] ?? '', 'status' => 'En attente']);
        $errors = $bkC->validate($d, (int) $id, true);
        if (!$errors) {
            $b = $bkC->makeBooking($d);
            if ($id === null) { $bkC->addBooking($b); flash('ok', 'Demande envoyée : le propriétaire doit la confirmer.'); }
            else              { $bkC->updateBooking($b, $id); flash('ok', 'Demande modifiée.'); }
            redirect('equipment-bookings');
        }
        if (isset($errors['equipment_id'])) $errors['start_date'] = $errors['equipment_id'];
        if (isset($errors['renter_id'])) $errors['start_date'] = $errors['renter_id'];
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Réserver un équipement | AQUINTIQ'; $currentPage = 'equipment'; $eqTab = 'catalogue';
require __DIR__ . '/includes/top.php';
require __DIR__ . '/includes/equipment-tabs.php';
?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <div class="eq-panel">
    <h2><?= $edit ? 'Modifier ma demande' : 'Louer' ?> : <?= e($eq['name']) ?></h2>
    <p class="eq-sub"><?= e((string) $eq['type']) ?> · <?= e(dt($eq['daily_rate_dt'])) ?> / jour · durée maximale <?= Booking::MAX_DAYS ?> jours</p>
    <form class="form" method="post" action="<?= e(url('booking-form', $edit ? ['id' => (int) $edit['id']] : ['equipment' => $eqId])) ?>" data-eq-validate data-booking data-rate="<?= e((string) $eq['daily_rate_dt']) ?>" novalidate>
      <?= csrfField() ?>
      <div class="row2">
        <label>Du<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" min="<?= e(BookingController::today()) ?>" required data-label="La date de début" data-type="date" data-not-past="<?= e(BookingController::today()) ?>" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
        <label>Au<input type="date" name="end_date" value="<?= e((string) $f('end_date')) ?>" required data-label="La date de fin" data-type="date" data-after="start_date" data-max-days="<?= Booking::MAX_DAYS ?>" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
      </div>
      <p class="eq-total" data-total></p>
      <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Envoyer la demande' ?></button>
      <a class="btn-link" href="<?= e(url($edit ? 'equipment-bookings' : 'equipment')) ?>">Annuler</a>
    </form>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
