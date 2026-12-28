<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une programmation d'arrosage (Back Office : toutes les zones).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation.php';
require_once __DIR__ . '/../../controllers/IrrigationScheduleController.php';

requireRole('Administrateur');
$sC = new IrrigationScheduleController(); $zC = new IrrigationZoneController();
$errors = []; $edit = null; $d = []; $zones = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $zones = $zC->getZonesWithDetails();
    if ($id !== null) { $edit = $sC->getScheduleById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-irrigation-schedule-form', $id ? ['id' => $id] : []); }
        $d = $sC->cleanInput($_POST);
        $errors = $sC->validate($d, $id);
        if (!$errors) {
            $s = $sC->makeSchedule($d);
            if ($id === null) { $sC->addSchedule($s); flash('ok', 'Programmation créée.'); } else { $sC->updateSchedule($s, $id); flash('ok', 'Programmation modifiée.'); }
            redirect('admin-irrigation');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = irrDbError($e);
}
$defaults = ['recurrence' => 'Quotidien', 'start_time' => '06:30', 'duration_min' => '20', 'start_date' => irrToday(), 'enabled' => '1'];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$selDays = array_filter(explode(',', (string) $f('days')), 'strlen');
$isOn = $d ? !empty($d['enabled']) && $d['enabled'] !== '0' : (bool) ($edit['enabled'] ?? 1);
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une programmation | AQUINTIQ'; $currentPage = 'admin-irrigation';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<?php if (!$zones): ?><p class="note">Il faut au moins une zone avant de créer une programmation.</p><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier la programmation #' . (int) $edit['id'] : 'Ajouter une programmation' ?></h2><a class="btn-sec" href="<?= e(url('admin-irrigation')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-irrigation-schedule-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-schedule-form novalidate>
    <?= csrfField() ?>
    <label>Nom<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="60" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Zone<select name="zone_id" required data-label="La zone" class="<?= $cls('zone_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>" data-max="<?= (int) $z['max_duration_min'] ?>" <?= (string) $f('zone_id') === (string) $z['id'] ? 'selected' : '' ?>><?= e($z['name']) ?> (<?= e($z['farm_name']) ?>)</option><?php endforeach; ?></select><?= $err('zone_id') ?></label>
    <label>Heure de début<input type="time" name="start_time" value="<?= e((string) $f('start_time')) ?>" required data-label="L’heure" class="<?= $cls('start_time') ?>"><?= $err('start_time') ?></label>
    <label>Durée (min)<input name="duration_min" inputmode="numeric" value="<?= e((string) $f('duration_min')) ?>" required data-label="La durée" data-type="number" data-minval="1" data-maxval="240" class="<?= $cls('duration_min') ?>"><?= $err('duration_min') ?></label>
    <label>Récurrence<select name="recurrence" required data-label="La récurrence" class="<?= $cls('recurrence') ?>">
      <?php foreach (IrrigationSchedule::RECURRENCES as $r): ?><option <?= $f('recurrence') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select><?= $err('recurrence') ?></label>
    <label>Date de début<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" required data-label="La date" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
    <fieldset class="ir-days full" data-days><legend>Jours (récurrence hebdomadaire)</legend>
      <?php foreach (IrrigationSchedule::DAYS as $n => $lab): ?><label><input type="checkbox" name="days[]" value="<?= $n ?>" <?= in_array((string) $n, $selDays, true) ? 'checked' : '' ?>> <?= e($lab) ?></label><?php endforeach; ?>
      <?= $err('days') ?></fieldset>
    <label class="ir-check full"><input type="checkbox" name="enabled" value="1" <?= $isOn ? 'checked' : '' ?>> Programmation activée</label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
