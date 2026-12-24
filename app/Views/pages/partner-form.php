<section class="content partners-page">
  <div class="page-title"><h1><?= $id?'Modifier':'Ajouter' ?> un partenaire</h1><p>Informations du partenaire.</p></div>
  <?php if(!empty($errors['general'])): ?><p class="flash err"><?= e($errors['general']) ?></p><?php endif; ?>
  <form class="card form-card edit-form-grid" method="post" enctype="multipart/form-data" action="<?= e(url('admin-partner-form',$id?['id'=>$id]:[])) ?>" data-validate="partner" novalidate>
    <?= csrfField() ?>
    <label>Nom *<input name="name" maxlength="100" value="<?= e($d['name']) ?>"><small class="field-error"><?= e($errors['name']??'') ?></small></label>
    <label>Type *<select name="type"><option value="">Choisir un type</option><?php foreach(['Coopérative','Fournisseur','École','Institution','Autre'] as $v): ?><option value="<?= e($v) ?>" <?= $d['type']===$v?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['type']??'') ?></small></label>
    <label>Email *<input type="text" inputmode="email" name="email" maxlength="120" value="<?= e($d['email']) ?>"><small class="field-error"><?= e($errors['email']??'') ?></small></label>
    <label>Téléphone<input name="phone" inputmode="tel" maxlength="20" value="<?= e($d['phone']) ?>"><small class="field-error"><?= e($errors['phone']??'') ?></small></label>
    <label>Adresse<input name="address" maxlength="255" value="<?= e($d['address']) ?>"><small class="field-error"><?= e($errors['address']??'') ?></small></label>
    <label class="full">Description<textarea name="description" rows="4" maxlength="1500" placeholder="Présentez l’organisation et son activité..."><?= e($d['description']??'') ?></textarea></label>
    <label class="full">Avantages du partenariat<textarea name="advantages" rows="4" maxlength="1200" placeholder="Un avantage par ligne..."><?= e($d['advantages']??'') ?></textarea><small>Chaque ligne sera affichée comme un avantage.</small></label>
    <label>Logo du partenaire (PNG, JPG ou WEBP — 2 Mo max.)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"><small class="field-error"><?= e($errors['logo']??'') ?></small><?php if(!empty($d['logo'])): ?><small>Logo actuel : <?= e(basename($d['logo'])) ?></small><?php endif; ?></label>
    <label>Statut *<select name="status"><option value="Actif" <?= $d['status']==='Actif'?'selected':'' ?>>Actif</option><option value="Inactif" <?= $d['status']==='Inactif'?'selected':'' ?>>Inactif</option></select><small class="field-error"><?= e($errors['status']??'') ?></small></label>
    <div class="form-actions"><button class="btn-add" type="submit">Enregistrer</button><a class="btn-sec" href="<?= e(url('admin-partners')) ?>">Annuler</a></div>
  </form>
</section>
