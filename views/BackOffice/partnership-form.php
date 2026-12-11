<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un partenariat : même page, comme activite-form.php chez le prof.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnershipController.php';
require_once __DIR__ . '/../../controllers/PartnerController.php';

requireRole('Administrateur');
$psC = new PartnershipController();
$errors = []; $edit = null; $d = []; $partners = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    $partners = (new PartnerController())->getAllPartners();
    if ($id !== null) {
        $edit = $psC->getPartnershipById($id);
        if (!$edit) { flash('err', 'Partenariat introuvable.'); redirect('admin-partners'); }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-partnership-form', $id ? ['id' => $id] : []); }
        $d = $psC->cleanInput($_POST);
        $errors = $psC->validate($d);
        if (!$errors) {
            $ps = $psC->makePartnership($d);
            if ($id === null) { $psC->addPartnership($ps); flash('ok', 'Partenariat ajouté.'); }
            else              { $psC->updatePartnership($ps, $id); flash('ok', 'Partenariat modifié.'); }
            redirect('admin-partners');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql (ou database/update-partenaires.sql).';
}
$defaults = ['status' => 'En préparation', 'budget_dt' => '0'];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un partenariat | AQUINTIQ'; $currentPage = 'admin-partners';
require __DIR__ . '/partials/top.php';
?>
<section class="content partners-page">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('handshake', 28) ?></span><div><h1><?= $edit ? 'Modifier le partenariat #' . (int) $edit['id'] : 'Ajouter un partenariat' ?></h1><p>Convention rattachée à un partenaire existant.</p></div></div>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouveau partenariat' ?></h2><a class="btn-sec" href="<?= e(url('admin-partners')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-partnership-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Partenaire<select name="partner_id" required data-label="Le partenaire" class="<?= $cls('partner_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($partners as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $f('partner_id') === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
    </select><?= $err('partner_id') ?></label>
    <label>Titre<input name="title" value="<?= e((string) $f('title')) ?>" required data-label="Le titre" data-min="2" data-max="120" class="<?= $cls('title') ?>"><?= $err('title') ?></label>
    <label>Date de début<input type="date" name="start_date" value="<?= e((string) $f('start_date')) ?>" required data-label="La date de début" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
    <label>Date de fin<input type="date" name="end_date" value="<?= e((string) $f('end_date')) ?>" required data-label="La date de fin" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
    <label>Budget (DT)<input name="budget_dt" inputmode="decimal" value="<?= e((string) $f('budget_dt')) ?>" required data-label="Le budget" data-type="number" data-minval="0" data-maxval="99999999" class="<?= $cls('budget_dt') ?>"><?= $err('budget_dt') ?></label>
    <label>Statut<select name="status"><?php foreach (Partnership::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('status') ?></label>
    <label class="full">Description (facultatif)<textarea name="description" rows="3" maxlength="1500" data-label="La description" data-max="1500"><?= e((string) $f('description')) ?></textarea><?= $err('description') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
