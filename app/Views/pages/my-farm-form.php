<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('farm', 40) ?></span><h1><?= $edit ? 'Modifier ma ferme' : 'Ajouter une ferme' ?></h1></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('farm-form', $edit ? ['id' => (int) $edit['id']] : [])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom de la ferme<input name="name" value="<?= e((string) $f('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <div class="row2">
      <label>Région<input name="region" value="<?= e((string) $f('region')) ?>" data-label="La région" data-max="60" class="<?= $cls('region') ?>"><?= $err('region') ?></label>
      <label>Superficie (ha)<input name="area_ha" inputmode="decimal" value="<?= e((string) $f('area_ha')) ?>" required data-label="La superficie" data-type="number" data-minval="0.01" data-maxval="100000" class="<?= $cls('area_ha') ?>"><?= $err('area_ha') ?></label>
    </div>
    <label>Source d’eau (facultatif)<select name="water_source" class="<?= $cls('water_source') ?>">
      <option value="">— Non précisée —</option>
      <?php foreach (Farm::WATER_SOURCES as $w): ?><option value="<?= e($w) ?>" <?= (string) $f('water_source') === $w ? 'selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?>
    </select><?= $err('water_source') ?></label>
    <label>Description (facultatif)<input name="description" value="<?= e((string) $f('description')) ?>" data-label="La description" data-max="255" class="<?= $cls('description') ?>"><?= $err('description') ?></label>
    <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Créer la ferme' ?></button>
    <a class="btn-sec" href="<?= e($edit ? url('farm', ['id' => (int) $edit['id']]) : url('farms')) ?>">Annuler</a>
  </form>
</section>
