<?php
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/AccountController.php';
$me = requireAuth();
$csrf = csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // POST → Redirect → GET
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $r = (new AccountController())->saveProfile((int) $me['id'], trim((string) ($_POST['name'] ?? '')), trim((string) ($_POST['phone'] ?? '')), $_FILES['photo'] ?? null, !empty($_POST['remove_photo']));
            $_SESSION['user']['name'] = trim((string) $_POST['name']);
            if ($r['photoChanged']) $_SESSION['user']['photo'] = $r['photo'];
            flash('ok', 'Modifications enregistrées.');
        } catch (RuntimeException $e) {
            flash('err', $e->getMessage());
        }
    }
    redirect('account');
}

$flash = takeFlash();
try { $u = (new UserController())->getUserById((int) $me['id']); } catch (PDOException $e) { $u = null; }
$u ??= $me + ['phone' => null];
$title = 'Mon compte | AQUINTIQ'; $currentPage = 'account';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head">
  <div class="wrap">
    <p class="kicker"><?= icon('users', 16) ?> Mon compte</p>
    <h1>Paramètres du compte</h1>
    <p class="lead">Changez votre photo de profil et vos informations.</p>
  </div>
</section>

<div class="wrap">
  <?php if (!empty($flash)): ?>
    <div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
  <?php endif; ?>

  <form class="form acct" method="post" action="<?= e(url('account')) ?>" enctype="multipart/form-data" data-validate novalidate>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <div class="acct-photo">
      <div id="avatarPreview"><?= avatarHtml($u, 'xl') ?></div>
      <label for="photoInput">Photo de profil</label>
      <input type="file" id="photoInput" name="photo" accept="image/jpeg,image/png,image/webp">
      <p class="acct-hint" id="photoMsg">JPG, PNG ou WebP, 2 Mo maximum. Sans photo, vos initiales s’affichent.</p>
      <?php if (!empty($u['photo'])): ?>
        <label class="acct-check"><input type="checkbox" name="remove_photo" value="1"> Supprimer ma photo</label>
      <?php endif; ?>
    </div>

    <div class="acct-fields">
      <label>Nom complet
        <input type="text" name="name" required maxlength="80" data-label="Le nom" data-min="2" data-max="80" value="<?= e($u['name'] ?? '') ?>" autocomplete="name">
      </label>
      <label>Adresse e-mail
        <input type="email" value="<?= e($u['email'] ?? '') ?>" disabled>
      </label>
      <label>Téléphone (facultatif)
        <input type="tel" name="phone" maxlength="20" data-label="Le téléphone" data-type="phone" value="<?= e($u['phone'] ?? '') ?>" autocomplete="tel">
      </label>
      <button class="btn btn-green" type="submit">Enregistrer</button>
    </div>
  </form>

  <h2 class="tbl-title">Changer mon mot de passe</h2>
  <form class="form acct" method="post" action="<?= e(url('account-password')) ?>" novalidate>
    <?= csrfField() ?>
    <div class="acct-fields">
      <label>Mot de passe actuel
        <input type="password" name="current" required autocomplete="current-password">
      </label>
      <label>Nouveau mot de passe (8 caractères minimum)
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
      </label>
      <label>Confirmer le nouveau mot de passe
        <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
      </label>
      <button class="btn btn-green" type="submit">Changer le mot de passe</button>
    </div>
  </form>
</div>
<script src="<?= asset('js/validate.js') ?>" defer></script>
<?php require __DIR__ . '/includes/bottom.php'; ?>
