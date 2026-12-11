<?php
// Mot de passe oublié : l'utilisateur saisit son e-mail et reçoit un lien. Réponse identique que le compte existe ou non.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PasswordResetController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // POST → Redirect → GET
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        try {
            $res = (new PasswordResetController())->request(strtolower(trim((string) ($_POST['email'] ?? ''))));
            // Mode démonstration : e-mail non configuré ET requête venue de la machine locale → on affiche le lien à l'écran.
            if ($res && !$res['sent'] && isLocalClient()) $_SESSION['dev_link'] = $res['link'];
            flash('ok', 'Si cette adresse correspond à un compte, un e-mail contenant un lien de réinitialisation (valable 1 heure) vient d’être envoyé.');
        } catch (PDOException $e) {
            flash('err', 'Service indisponible : vérifiez la base de données (table password_reset : database/update-mot-de-passe.sql).');
        }
    }
    redirect('forgot');
}

$flash = takeFlash();
$devLink = $_SESSION['dev_link'] ?? null; unset($_SESSION['dev_link']);
$title = 'Mot de passe oublié | AQUINTIQ'; $currentPage = 'login';
require __DIR__ . '/includes/top.php';
?>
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
<?php require __DIR__ . '/includes/bottom.php'; ?>
