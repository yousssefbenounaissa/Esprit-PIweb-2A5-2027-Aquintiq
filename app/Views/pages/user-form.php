<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('users', 28) ?></span><div><h1><?= $edit ? 'Modifier l’utilisateur #' . (int) $edit['id'] : 'Ajouter un utilisateur' ?></h1><p>Tous les champs sont vérifiés en JavaScript puis en PHP.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouveau compte' ?></h2>
    <a class="btn-sec" href="<?= e(url('admin-users')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-user-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom complet<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>E-mail<input type="email" name="email" value="<?= e((string) $f('email')) ?>" required data-label="L’e-mail" data-type="email" data-max="120" class="<?= $cls('email') ?>"><?= $err('email') ?></label>
    <label>Téléphone<input name="phone" value="<?= e((string) $f('phone')) ?>" data-label="Le téléphone" data-type="phone" class="<?= $cls('phone') ?>"><?= $err('phone') ?></label>
    <label>Rôle<select name="role_id" required data-label="Le rôle" class="<?= $cls('role_id') ?>">
      <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (int) $f('role_id') === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
    </select><?= $err('role_id') ?></label>
    <label>Mot de passe <?= $edit ? '(laisser vide = inchangé)' : '' ?><input type="password" name="password" autocomplete="new-password" <?= $edit ? '' : 'required' ?> data-label="Le mot de passe" data-min="8" class="<?= $cls('password') ?>"><?= $err('password') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
