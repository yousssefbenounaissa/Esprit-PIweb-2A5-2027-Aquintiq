<section class="content partners-page">
  <div class="page-title"><h1><?= $id?'Modifier':'Ajouter' ?> un partenariat</h1><p>Convention et détails du partenariat.</p></div>
  <?php if(!empty($errors['general'])): ?><p class="flash err"><?= e($errors['general']) ?></p><?php endif; ?>
  <form class="card form-card edit-form-grid" method="post" action="<?= e(url('admin-partnership-form',$id?['id'=>$id]:[])) ?>" data-validate="partnership">
    <?= csrfField() ?>
    <label>Partenaire *<select name="partenaire_id" required><option value="">Choisir un partenaire</option><?php foreach($partners as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (string)$d['partenaire_id']===(string)$p['id']?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['partenaire_id']??'') ?></small></label>
    <label>Titre *<input name="title" maxlength="120" required value="<?= e($d['title']) ?>"><small class="field-error"><?= e($errors['title']??'') ?></small></label>
    <label>Date début *<input type="date" name="start_date" required value="<?= e($d['start_date']) ?>"><small class="field-error"><?= e($errors['start_date']??'') ?></small></label>
    <label>Date fin *<input type="date" name="end_date" required value="<?= e($d['end_date']) ?>"><small class="field-error"><?= e($errors['end_date']??'') ?></small></label>
    <label>Budget (DT) *<input type="number" name="budget_dt" min="0" max="99999999.999" step="0.001" required value="<?= e($d['budget_dt']) ?>"><small class="field-error"><?= e($errors['budget_dt']??'') ?></small></label>
    <label>Statut *<select name="status" required><?php foreach($statuses as $s): ?><option value="<?= e($s) ?>" <?= $d['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($errors['status']??'') ?></small></label>
    <label class="field-full">Description<textarea name="description" rows="3"><?= e($d['description']) ?></textarea></label>
    <div class="form-actions"><button class="btn-add" type="submit">Enregistrer</button><a class="btn-sec" href="<?= e(url('admin-partners')) ?>">Annuler</a></div>
  </form>
</section>
