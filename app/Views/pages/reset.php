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
