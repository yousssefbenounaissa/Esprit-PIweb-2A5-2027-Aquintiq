<?php
// Nouveau mot de passe grâce au lien reçu par e-mail (?token=...). Le lien est à usage unique et expire après 1 heure.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PasswordResetController.php';

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$error = null; $row = null;
try {
    $resetC = new PasswordResetController();
    $row = $resetC->findValid($token);
    if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) {
            $error = 'Session expirée, veuillez réessayer.';
        } elseif ($error = PasswordResetController::passwordError((string) ($_POST['password'] ?? ''), (string) ($_POST['confirm'] ?? ''))) {
            // erreur affichée ci-dessous
        } else {
            (new UserController())->updatePassword((int) $row['user_id'], (string) $_POST['password']);
            $resetC->deleteForUser((int) $row['user_id']);   // le lien ne peut plus servir
            flash('ok', 'Mot de passe modifié. Vous pouvez maintenant vous connecter.');
            redirect('login');
        }
    }
} catch (PDOException $e) {
    $error = 'Service indisponible : vérifiez la base de données.';
}
$valid = $row !== null;
$title = 'Nouveau mot de passe | AQUINTIQ'; $currentPage = 'login';
require __DIR__ . '/includes/top.php';
?>
<section class="page-head">
  <div class="wrap">
    <p class="kicker"><?= icon('users', 16) ?> Connexion</p>
    <h1>Nouveau mot de passe</h1>
  </div>
</section>
<div class="wrap">
<?php if (!$valid): ?>
  <div class="flash err" role="alert">Ce lien est invalide ou expiré.</div>
  <p><a class="btn btn-green" href="<?= e(url('forgot')) ?>">Demander un nouveau lien</a></p>
<?php else: ?>
  <?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form class="form acct" method="post" action="<?= e(url('reset')) ?>" novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="acct-fields">
      <label>Nouveau mot de passe (8 caractères minimum)
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
      </label>
      <label>Confirmer le mot de passe
        <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
      </label>
      <button class="btn btn-green" type="submit">Enregistrer le mot de passe</button>
    </div>
  </form>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/bottom.php'; ?>
