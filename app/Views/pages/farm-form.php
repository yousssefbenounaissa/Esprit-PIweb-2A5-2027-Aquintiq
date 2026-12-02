<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('farm', 28) ?></span><div><h1><?= $edit ? 'Modifier la ferme #' . (int) $edit['id'] : 'Ajouter une ferme' ?></h1><p>Tous les champs sont vérifiés en JavaScript puis en PHP.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier' : 'Nouvelle ferme' ?></h2>
    <a class="btn-sec" href="<?= e(url('admin-farms')) ?>">Retour à la liste</a></div>
  <form class="bform" method="post" action="<?= e(url('admin-farm-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom de la ferme<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Région<input name="region" value="<?= e((string) $f('region')) ?>" data-label="La région" data-max="60" class="<?= $cls('region') ?>"><?= $err('region') ?></label>
    <label>Superficie (ha)<input name="area_ha" inputmode="decimal" value="<?= e((string) $f('area_ha')) ?>" required data-label="La superficie" data-type="number" data-minval="0.01" data-maxval="100000" class="<?= $cls('area_ha') ?>"><?= $err('area_ha') ?></label>
    <label>Source d’eau (facultatif)<select name="water_source" class="<?= $cls('water_source') ?>">
      <option value="">— Non précisée —</option>
      <?php foreach (Farm::WATER_SOURCES as $w): ?><option value="<?= e($w) ?>" <?= (string) $f('water_source') === $w ? 'selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?>
    </select><?= $err('water_source') ?></label>
    <label>Description (facultatif)<input name="description" value="<?= e((string) $f('description')) ?>" data-label="La description" data-max="255" class="<?= $cls('description') ?>"><?= $err('description') ?></label>
    <label>Propriétaire (agriculteur)<select name="owner_id" required data-label="Le propriétaire" class="<?= $cls('owner_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($farmers as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $f('owner_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option><?php endforeach; ?>
    </select><?= $err('owner_id') ?></label>
    <label>Technicien (facultatif)<select name="technician_id" class="<?= $cls('technician_id') ?>">
      <option value="">— Aucun —</option>
      <?php foreach ($techs as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $f('technician_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
    </select><?= $err('technician_id') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>
</section>
