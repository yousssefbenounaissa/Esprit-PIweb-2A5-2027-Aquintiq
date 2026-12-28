<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une programmation d'arrosage.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/irrigation-ui.php';

$me = irrAccess();
$sC = new IrrigationScheduleController(); $zC = new IrrigationZoneController();
$errors = []; $edit = null; $d = []; $zones = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $zones = $zC->getZonesWithDetails($zC->farmIdsFor($me));
    if ($id !== null) {
        $edit = $sC->getScheduleById($id); $ez = $edit ? $zC->getZoneById((int) $edit['zone_id']) : null;
        if (!$edit || !$ez || !$zC->canUse($ez, $me)) notFound();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('irrigation-schedule-form', $id ? ['id' => $id] : []); }
        $d = $sC->cleanInput($_POST);
        $zone = ctype_digit($d['zone_id']) ? irrZoneFor((int) $d['zone_id'], $me) : null;
        $errors = !$zone ? ['zone_id' => 'Choisissez une de vos zones.'] : $sC->validate($d, $id);
        if (!$errors) {
            $s = $sC->makeSchedule($d);
            if ($id === null) { $sC->addSchedule($s); flash('ok', 'Programmation créée.'); } else { $sC->updateSchedule($s, $id); flash('ok', 'Programmation modifiée.'); }
            redirect('irrigation-planning', ['farm' => (int) $zone['farm_id']]);
        }
    }
} catch (PDOException $e) {
    $errors['form'] = irrDbError($e);
}
$defZone = ''; if (isset($_GET['farm'])) foreach ($zones as $z) if ((int) $z['farm_id'] === (int) $_GET['farm']) { $defZone = (string) $z['id']; break; }
$defaults = ['recurrence' => 'Quotidien', 'start_time' => '06:30', 'duration_min' => '20', 'start_date' => irrToday(), 'enabled' => '1', 'zone_id' => $defZone];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$selDays = array_filter(explode(',', (string) $f('days')), 'strlen');
$isOn = $d ? !empty($d['enabled']) && $d['enabled'] !== '0' : (bool) ($edit['enabled'] ?? 1);
$flash = takeFlash();
$title = ($edit ? 'Modifier la programmation' : 'Nouvelle programmation') . ' | AQUINTIQ'; $currentPage = 'irrigation';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('drop', 40) ?></span><h1><?= $edit ? 'Modifier la programmation' : 'Nouvelle programmation' ?></h1></div></header>
<section class="wrap ir">
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <?php if (!$zones): ?><p class="pl-empty">Créez d’abord une <a href="<?= e(url('irrigation-zone-form')) ?>">zone d’irrigation</a>.</p>
  <?php else: ?>
  <form class="form" method="post" action="<?= e(url('irrigation-schedule-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate data-schedule-form novalidate>
    <?= csrfField() ?>
    <label>Nom<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="60" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Zone<select name="zone_id" required data-label="La zone" class="<?= $cls('zone_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>" data-max="<?= (int) $z['max_duration_min'] ?>" <?= (string) $f('zone_id') === (string) $z['id'] ? 'selected' : '' ?>><?= e($z['name']) ?> (<?= e($z['farm_name']) ?>)</option><?php endforeach; ?></select><?= $err('zone_id') ?></label>
    <div class="row2">
      <label>Heure de début<input type="time" name="start_time" value="<?= e((string) $f('start_time')) ?>" required data-label="L’heure" class="<?= $cls('start_time') ?>"><?= $err('start_time') ?></label>
      <label>Durée (min)<input name="duration_min" inputmode="numeric" value="<?= e((string) $f('duration_min')) ?>" required data-label="La durée" data-type="number" data-minval="1" data-maxval="240" class="<?= $cls('duration_min') ?>"><?= $err('duration_min') ?></label>
    </div>
    <div class="row2">
      <label>Récurrence<select name="recurrence" required data-label="La récurrence" class="<?= $cls('recurrence') ?>">
        <?php foreach (IrrigationSchedule::RECURRENCES as $r): ?><option <?= $f('recurrence') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select><?= $err('recurrence') ?></label>
      <label>Date de début<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" required data-label="La date" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
    </div>
    <fieldset class="ir-days" data-days><legend>Jours (récurrence hebdomadaire)</legend>
      <?php foreach (IrrigationSchedule::DAYS as $n => $lab): ?><label><input type="checkbox" name="days[]" value="<?= $n ?>" <?= in_array((string) $n, $selDays, true) ? 'checked' : '' ?>> <?= e($lab) ?></label><?php endforeach; ?>
      <?= $err('days') ?></fieldset>
    <label class="ir-check"><input type="checkbox" name="enabled" value="1" <?= $isOn ? 'checked' : '' ?>> Programmation activée</label>
    <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Créer la programmation' ?></button>
    <a class="btn-sec" href="<?= e(url('irrigation-planning')) ?>">Annuler</a>
  </form>
  <?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/irrigation.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
