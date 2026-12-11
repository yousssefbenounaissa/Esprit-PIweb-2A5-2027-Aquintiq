<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une formation (Back Office).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';

requireRole('Administrateur');
$fC = new FormationController();
$errors = []; $edit = null; $d = []; $trainers = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $trainers = $fC->getTrainers();
    if ($id !== null) { $edit = $fC->getFormationById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-formation-form', $id ? ['id' => $id] : []); }
        $d = $fC->cleanInput($_POST);
        $errors = $fC->validate($d, (int) $id);
        if (!$errors) {
            $f = $fC->makeFormation($d);
            if ($id === null) { $fC->addFormation($f); flash('ok', 'Formation ajoutée.'); }
            else              { $fC->updateFormation($f, $id); flash('ok', 'Formation modifiée.'); }
            redirect('admin-training');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/update-formations.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'status' ? 'Publié' : ($k === 'level' ? 'Débutant' : '')));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une formation | AQUINTIQ'; $currentPage = 'admin-training';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier la formation #' . (int) $edit['id'] : 'Ajouter une formation' ?></h2><a class="btn-sec" href="<?= e(url('admin-training')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-formation-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-tvalidate novalidate>
    <?= csrfField() ?>
    <label class="span2">Titre<input name="title" value="<?= e((string) $f('title')) ?>" required data-label="Le titre" data-min="3" data-max="120" class="<?= $cls('title') ?>"><?= $err('title') ?></label>
    <label class="span2">Description<textarea name="description" data-label="La description" data-max="4000" class="<?= $cls('description') ?>"><?= e((string) $f('description')) ?></textarea><?= $err('description') ?></label>
    <label>Formateur<select name="trainer_id" required data-label="Le formateur" class="<?= $cls('trainer_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($trainers as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (string) $f('trainer_id') === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select><?= $err('trainer_id') ?></label>
    <label>Niveau<select name="level" required data-label="Le niveau" class="<?= $cls('level') ?>"><?php foreach (Formation::LEVELS as $l): ?><option <?= $f('level') === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('level') ?></label>
    <label>Durée (heures)<input name="duration_h" inputmode="numeric" value="<?= e((string) $f('duration_h')) ?>" required data-label="La durée" data-int data-num-min="1" data-num-max="200" class="<?= $cls('duration_h') ?>"><?= $err('duration_h') ?></label>
    <label>Places<input name="capacity" inputmode="numeric" value="<?= e((string) $f('capacity')) ?>" required data-label="Les places" data-int data-num-min="1" data-num-max="500" class="<?= $cls('capacity') ?>"><?= $err('capacity') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('status') ?>"><?php foreach (Formation::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('status') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
