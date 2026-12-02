<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('farm', 40) ?></span><h1><?= $edit ? 'Modifier la parcelle' : 'Ajouter une parcelle' ?></h1><p class="lead">Ferme « <?= e($farm['name']) ?> » · il reste <?= e(rtrim(rtrim(number_format($free, 2, ',', ' '), '0'), ',')) ?> ha libres.</p></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($errors['form'])): ?><div class="flash err" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('plot-form', $edit ? ['id' => (int) $edit['id']] : ['farm' => (int) $farm['id']])) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <div class="row2">
      <label>Nom de la parcelle<input name="label" value="<?= e((string) $f('label')) ?>" required data-label="Le nom de la parcelle" data-max="40" class="<?= $cls('label') ?>"><?= $err('label') ?></label>
      <label>Surface (ha)<input name="area_ha" inputmode="decimal" value="<?= e((string) $f('area_ha')) ?>" required data-label="La surface" data-type="number" data-minval="0.01" data-maxval="100000" class="<?= $cls('area_ha') ?>"><?= $err('area_ha') ?></label>
    </div>
    <div class="row2">
      <label>Culture (facultatif)<select name="crop_id" class="<?= $cls('crop_id') ?>">
        <option value="">— Aucune —</option>
        <?php foreach ($crops as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $f('crop_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select><?= $err('crop_id') ?></label>
      <label>Humidité du sol, % (facultatif)<input name="soil_moisture" inputmode="numeric" value="<?= e((string) $f('soil_moisture')) ?>" data-label="L’humidité" data-type="number" data-int data-minval="0" data-maxval="100" class="<?= $cls('soil_moisture') ?>"><?= $err('soil_moisture') ?></label>
    </div>
    <label>Type de sol (facultatif)<select name="soil_type" class="<?= $cls('soil_type') ?>">
      <option value="">— Non précisé —</option>
      <?php foreach (Plot::SOIL_TYPES as $s): ?><option value="<?= e($s) ?>" <?= (string) $f('soil_type') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $err('soil_type') ?></label>
    <label>Irrigation (facultatif)<select name="irrigation_type" class="<?= $cls('irrigation_type') ?>">
      <option value="">— Non précisée —</option>
      <?php foreach (Plot::IRRIGATION_TYPES as $s): ?><option value="<?= e($s) ?>" <?= (string) $f('irrigation_type') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $err('irrigation_type') ?></label>
    <label>pH du sol, 0 à 14 (facultatif)<input name="ph" inputmode="decimal" value="<?= e((string) $f('ph')) ?>" data-label="Le pH" data-type="number" data-minval="0" data-maxval="14" class="<?= $cls('ph') ?>"><?= $err('ph') ?></label>
    <label>Date de plantation (facultatif)<input type="date" name="planting_date" value="<?= e((string) $f('planting_date')) ?>" class="<?= $cls('planting_date') ?>"><?= $err('planting_date') ?></label>
    <label>Remarques (facultatif)<input name="notes" value="<?= e((string) $f('notes')) ?>" data-label="Les remarques" data-max="255" class="<?= $cls('notes') ?>"><?= $err('notes') ?></label>
    <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter la parcelle' ?></button>
    <a class="btn-sec" href="<?= e(url('farm', ['id' => (int) $farm['id']])) ?>">Annuler</a>
  </form>
</section>
