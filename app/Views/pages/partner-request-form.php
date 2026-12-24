<section class="content partners-page">
  <div class="page-title"><h1>Modifier une demande de partenaire</h1><p>Corrigez les informations reçues depuis le Front Office.</p></div>
  <div class="card form-card" style="margin-bottom:18px"><p><strong>Référence :</strong> #<?= (int)$request['id'] ?> &nbsp; <strong>Statut :</strong> <?= e($request['status']) ?></p>
    <p>Les changements seront également appliqués à la fiche du partenaire si la demande est déjà approuvée.</p></div>
  <?php if(!empty($errors['general'])): ?><p class="flash err"><?= e($errors['general']) ?></p><?php endif; ?>
  <form class="card form-card edit-form-grid" data-validate="request" novalidate method="post" action="<?= e(url('admin-partner-request-form',['id'=>$id])) ?>">
    <?= csrfField() ?>
    <label>Nom de l’organisation *<input name="name" maxlength="100" value="<?= e($d['name']) ?>"><small class="field-error"><?= e($errors['name']??'') ?></small></label>
    <label>Type *<select name="type"><?php foreach(['Coopérative','Fournisseur','École','Institution','Autre'] as $type): ?><option value="<?= e($type) ?>" <?= $d['type']===$type?'selected':'' ?>><?= e($type) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['type']??'') ?></small></label>
    <label>E-mail *<input type="text" inputmode="email" name="email" maxlength="120" value="<?= e($d['email']) ?>"><small class="field-error"><?= e($errors['email']??'') ?></small></label>
    <label>Téléphone<input name="phone" inputmode="tel" maxlength="20" value="<?= e($d['phone']) ?>"><small class="field-error"><?= e($errors['phone']??'') ?></small></label>
    <label>Adresse<input name="address" maxlength="255" value="<?= e($d['address']) ?>"><small class="field-error"><?= e($errors['address']??'') ?></small></label>
    <label>Site web<input type="text" inputmode="url" name="url" maxlength="200" value="<?= e($d['url']) ?>"><small class="field-error"><?= e($errors['url']??'') ?></small></label>
    <label class="full">Proposition<textarea name="message" rows="5" maxlength="1500"><?= e($d['message']) ?></textarea><small class="field-error"><?= e($errors['message']??'') ?></small></label>
    <div class="form-actions"><button class="btn-add" type="submit">Enregistrer les modifications</button><a class="btn-sec" href="<?= e(url('admin-partners')) ?>">Annuler</a></div>
  </form>
</section>
