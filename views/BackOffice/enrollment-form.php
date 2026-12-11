<?php
// Ajouter (sans ?id=) ou modifier (?id=3) une inscription (Back Office).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';
require_once __DIR__ . '/../../controllers/UserController.php';

requireRole('Administrateur');
$eC = new EnrollmentController();
$errors = []; $edit = null; $d = []; $formations = []; $users = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $formations = (new FormationController())->searchFormations(new TrainingSearch(0), false);
    $users = (new UserController())->getAllUsers();
    if ($id !== null) { $edit = $eC->getEnrollmentById($id); if (!$edit) notFound(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-enrollment-form', $id ? ['id' => $id] : []); }
        [$errors, $d] = $eC->validate($eC->cleanInput($_POST), (int) $id);
        if (!$errors) {
            $en = $eC->makeEnrollment($d, $edit);
            if ($id === null) { $eC->addEnrollment($en); flash('ok', 'Inscription ajoutée.'); }
            else              { $eC->updateEnrollment($en, $id); flash('ok', 'Inscription modifiée.'); }
            redirect('admin-training');
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/update-formations.sql.';
}
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($k === 'status' ? 'Inscrit' : ($k === 'progress' ? '0' : '')));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' une inscription | AQUINTIQ'; $currentPage = 'admin-training';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier l’inscription #' . (int) $edit['id'] : 'Ajouter une inscription' ?></h2><a class="btn-sec" href="<?= e(url('admin-training')) ?>">Annuler</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-enrollment-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-tvalidate novalidate>
    <?= csrfField() ?>
    <label>Formation<select name="course_id" required data-label="La formation" class="<?= $cls('course_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($formations as $fo): ?><option value="<?= (int) $fo['id'] ?>" <?= (string) $f('course_id') === (string) $fo['id'] ? 'selected' : '' ?>><?= e($fo['title']) ?></option><?php endforeach; ?></select><?= $err('course_id') ?></label>
    <label>Apprenant<select name="user_id" required data-label="L’apprenant" class="<?= $cls('user_id') ?>"><option value="">— Choisir —</option>
      <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (string) $f('user_id') === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select><?= $err('user_id') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('status') ?>"><?php foreach (Enrollment::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('status') ?></label>
    <label>Progression (%)<input name="progress" inputmode="numeric" value="<?= e((string) $f('progress')) ?>" required data-label="La progression" data-int data-num-min="0" data-num-max="100" class="<?= $cls('progress') ?>"><?= $err('progress') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
