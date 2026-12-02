<section class="page-head">
  <div class="wrap">
    <p class="kicker"><?= icon('users', 16) ?> Connexion</p>
    <h1>Mot de passe oublié</h1>
    <p class="lead">Entrez votre adresse e-mail : nous vous envoyons un lien pour choisir un nouveau mot de passe.</p>
  </div>
</section>
<div class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($devLink)): ?><div class="flash ok" role="status"><strong>Mode démonstration</strong> (e-mail non configuré, serveur local) : <a href="<?= e($devLink) ?>">ouvrir le lien de réinitialisation</a></div><?php endif; ?>
  <form class="form acct" method="post" action="<?= e(url('forgot')) ?>" novalidate>
    <?= csrfField() ?>
    <div class="acct-fields">
      <label>Adresse e-mail
        <input type="email" name="email" required maxlength="120" autocomplete="email">
      </label>
      <button class="btn btn-green" type="submit">Envoyer le lien</button>
      <p class="note"><a href="<?= e(url('login')) ?>">← Retour à la connexion</a></p>
    </div>
  </form>
</div>
