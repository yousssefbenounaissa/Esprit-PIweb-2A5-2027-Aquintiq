<?php
// Ajouter (sans ?id=) ou modifier (?id=3) un partenaire : même page, comme activite-form.php chez le prof.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnerController.php';
require_once __DIR__ . '/../../controllers/UserController.php';

requireRole('Administrateur');
$partnerC = new PartnerController();
$errors = []; $edit = null; $d = [];
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
try {
    if ($id !== null) {
        $edit = $partnerC->getPartnerById($id);
        if (!$edit) { flash('err', 'Partenaire introuvable.'); redirect('admin-partners'); }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('admin-partner-form', $id ? ['id' => $id] : []); }
        $d = $partnerC->cleanInput($_POST);
        $errors = $partnerC->validate($d, $id);
        $oldLogo = $edit['logo'] ?? null; $logo = $oldLogo;
        if (!$errors) {
            try { $logo = $partnerC->resolveLogo($_FILES['logo'] ?? null, !empty($_POST['remove_logo']), $oldLogo); }
            catch (RuntimeException $ex) { $errors['logo'] = $ex->getMessage(); }
        }
        if (!$errors) {
            $partner = $partnerC->makePartner($d, $logo);
            try {
                $owner = (int) ($_POST['user_id'] ?? 0) ?: null;
                if ($owner !== null && $partnerC->ownerTaken($owner, $id)) throw new RuntimeException('Ce compte gère déjà un autre partenaire.');
                if ($id === null) { $nid = $partnerC->addPartner($partner); $partnerC->setOwner($nid, $owner); flash('ok', 'Partenaire ajouté.'); }
                else              { $partnerC->updatePartner($partner, $id); $partnerC->setOwner($id, $owner); flash('ok', 'Partenaire modifié.'); }
            } catch (RuntimeException $ex) { $errors['user_id'] = $ex->getMessage(); }
            catch (PDOException $ex) { if ($logo !== $oldLogo) $partnerC->deleteLogo($logo); throw $ex; }
            if ($errors) { if ($logo !== $oldLogo) $partnerC->deleteLogo($logo); }   // rien n'a été enregistré
            else {
                if ($logo !== $oldLogo) $partnerC->deleteLogo($oldLogo);   // l'ancien logo est remplacé
                redirect('admin-partners');   // POST → Redirect → GET
            }
        }
    }
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql (ou database/update-partenaires.sql).';
}
try { $users = (new UserController())->getAllUsers(); } catch (PDOException $e) { $users = []; }
$defaults = ['type' => 'Coopérative', 'status' => 'Actif'];
$f   = fn(string $k) => $d[$k] ?? ($edit[$k] ?? ($defaults[$k] ?? ''));
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$title = 'Admin – ' . ($edit ? 'Modifier' : 'Ajouter') . ' un partenaire | AQUINTIQ'; $currentPage = 'admin-partners';
require __DIR__ . '/partials/top.php';
?>
<section class="content partners-page">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('handshake', 28) ?></span><div><h1><?= $edit ? 'Modifier le partenaire #' . (int) $edit['id'] : 'Ajouter un partenaire' ?></h1><p>Tous les champs sont vérifiés en JavaScript puis en PHP.</p></div></div>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouveau partenaire' ?></h2><a class="btn-sec" href="<?= e(url('admin-partners')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-partner-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" enctype="multipart/form-data" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="100" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Type<select name="type" required data-label="Le type" class="<?= $cls('type') ?>"><?php foreach (Partner::TYPES as $t): ?><option <?= $f('type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select><?= $err('type') ?></label>
    <label>E-mail<input type="email" name="email" value="<?= e((string) $f('email')) ?>" required data-label="L’e-mail" data-type="email" data-max="120" class="<?= $cls('email') ?>"><?= $err('email') ?></label>
    <label>Téléphone (facultatif)<input name="phone" value="<?= e((string) $f('phone')) ?>" data-label="Le téléphone" data-type="phone" class="<?= $cls('phone') ?>"><?= $err('phone') ?></label>
    <label>Adresse (facultatif)<input name="address" value="<?= e((string) $f('address')) ?>" data-label="L’adresse" data-max="255" class="<?= $cls('address') ?>"><?= $err('address') ?></label>
    <label>Site web (facultatif)<input name="url" value="<?= e((string) $f('url')) ?>" placeholder="https://…" data-label="Le site web" data-max="200" class="<?= $cls('url') ?>"><?= $err('url') ?></label>
    <label>Statut<select name="status"><?php foreach (Partner::STATUSES as $s): ?><option <?= $f('status') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?= $err('status') ?></label>
    <label>Compte qui gère cette fiche (facultatif)<select name="user_id" class="<?= $cls('user_id') ?>"><option value="">— Aucun —</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($d['user_id'] ?? $_POST['user_id'] ?? ($edit['user_id'] ?? 0)) === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> — <?= e($u['email']) ?></option><?php endforeach; ?></select><?= $err('user_id') ?></label>
    <label>Logo (PNG, JPG ou WebP, 2 Mo maximum)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="<?= $cls('logo') ?>"><?= $err('logo') ?></label>
    <?php if ($edit && partnerLogoUrl($edit['logo'] ?? null)): ?><label>Logo actuel<span class="mp-curimg"><img class="mp-img" src="<?= e((string) partnerLogoUrl($edit['logo'])) ?>" alt="Logo actuel" style="width:90px;height:auto"> <span><input type="checkbox" name="remove_logo" value="1"> Retirer</span></span></label><?php endif; ?>
    <label class="full">Description (facultatif)<textarea name="description" rows="4" maxlength="1500" data-label="La description" data-max="1500" placeholder="Présentez l’organisation et son activité..."><?= e((string) $f('description')) ?></textarea><?= $err('description') ?></label>
    <label class="full">Avantages du partenariat (facultatif)<textarea name="advantages" rows="4" maxlength="1200" data-label="Les avantages" data-max="1200" placeholder="Un avantage par ligne..."><?= e((string) $f('advantages')) ?></textarea><?= $err('advantages') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
