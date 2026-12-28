<?php
// « Ma fiche partenaire » : le compte lié à un partenaire (voir Back Office > Partenaires) modifie lui-même ses informations.
// Non modifiables ici : l'e-mail (identifiant de la fiche) et le statut (réservé à l'administrateur).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnerController.php';

$me = requireAuth();
$partnerC = new PartnerController();
$errors = []; $d = []; $p = null;
try {
    $p = $partnerC->getPartnerByUser((int) $me['id']);
    if (!$p) { flash('err', 'Aucune fiche partenaire n’est liée à votre compte. Contactez l’administrateur.'); redirect('partners'); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('partner-edit'); }
        $d = $partnerC->cleanInput($_POST);
        $d['email'] = strtolower((string) $p['email']); $d['status'] = (string) $p['status'];   // verrouillés
        $errors = $partnerC->validate($d, (int) $p['id']);
        $logo = $oldLogo = $p['logo'] ?? null;
        if (!$errors) {
            try { $logo = $partnerC->resolveLogo($_FILES['logo'] ?? null, !empty($_POST['remove_logo']), $oldLogo); }
            catch (RuntimeException $ex) { $errors['logo'] = $ex->getMessage(); }
        }
        if (!$errors) {
            try { $partnerC->updatePartner($partnerC->makePartner($d, $logo), (int) $p['id']); }
            catch (PDOException $ex) { if ($logo !== $oldLogo) $partnerC->deleteLogo($logo); throw $ex; }
            if ($logo !== $oldLogo) $partnerC->deleteLogo($oldLogo);
            flash('ok', 'Votre fiche partenaire a été mise à jour.');
            redirect('partner-edit');   // POST → Redirect → GET
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL.';
}
$f   = fn(string $k) => $d[$k] ?? ($p[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Ma fiche partenaire | AQUINTIQ'; $currentPage = 'partners';
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap">
  <span class="mod-ic"><?= icon('handshake', 40) ?></span>
  <h1>Ma fiche partenaire</h1>
  <p class="lead">Mettez à jour les informations affichées dans l’annuaire des partenaires.</p>
</div></header>
<section class="wrap partners-front">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <?php if ($p): ?>
  <form class="bform" method="post" action="<?= e(url('partner-edit')) ?>" enctype="multipart/form-data" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="100" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Type<select name="type" required class="<?= $cls('type') ?>"><?php foreach (Partner::TYPES as $t): ?><option <?= $f('type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select><?= $err('type') ?></label>
    <label>E-mail (non modifiable)<input type="email" value="<?= e((string) $p['email']) ?>" disabled></label>
    <label>Téléphone<input name="phone" value="<?= e((string) $f('phone')) ?>" data-label="Le téléphone" data-type="phone" class="<?= $cls('phone') ?>"><?= $err('phone') ?></label>
    <label>Adresse<input name="address" value="<?= e((string) $f('address')) ?>" data-label="L’adresse" data-max="255" class="<?= $cls('address') ?>"><?= $err('address') ?></label>
    <label>Site web<input name="url" value="<?= e((string) $f('url')) ?>" placeholder="https://…" data-label="Le site web" data-max="200" class="<?= $cls('url') ?>"><?= $err('url') ?></label>
    <label>Logo (PNG, JPG ou WebP, 2 Mo maximum)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="<?= $cls('logo') ?>"><?= $err('logo') ?></label>
    <?php if (partnerLogoUrl($p['logo'] ?? null)): ?><label>Logo actuel<span class="mp-curimg"><img class="mp-img" src="<?= e((string) partnerLogoUrl($p['logo'])) ?>" alt="Logo actuel" style="max-height:70px"></span><span><input type="checkbox" name="remove_logo" value="1"> Retirer le logo</span></label><?php endif; ?>
    <label class="full">Description<textarea name="description" rows="4" maxlength="1500" data-label="La description" data-max="1500"><?= e((string) $f('description')) ?></textarea><?= $err('description') ?></label>
    <label class="full">Avantages du partenariat (un par ligne)<textarea name="advantages" rows="4" maxlength="1200" data-label="Les avantages" data-max="1200"><?= e((string) $f('advantages')) ?></textarea><?= $err('advantages') ?></label>
    <div class="full"><button class="btn btn-lime" type="submit">Enregistrer</button> <a class="btn btn-ghost" href="<?= e(url('partners')) ?>">Retour</a></div>
  </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/bottom.php';
