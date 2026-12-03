<?php
$types=['Coopérative','Fournisseur','École','Institution','Autre'];
?>
<section class="content partners-page">
  <div class="page-title mod-title">
    <span class="mod-ic"><?= icon('handshake',28) ?></span>
    <div><h1>Partenaires</h1><p>Coopératives, fournisseurs et écoles qui accompagnent AQUINTIQ : annuaire et conventions.</p></div>
  </div>
  <?php if($flash): ?><div class="flash <?= $flash['type']==='ok'?'ok':'err' ?>"><?= e($flash['text']) ?></div><?php endif; ?>

  <section class="card tcard partner-table-card">
    <div class="tcard-head"><h2>Liste des partenaires (<?= count($partners) ?>)</h2>
      <a class="btn-add" href="<?= e(url('admin-partner-form')) ?>">+ Ajouter</a></div>
    <div class="t-scroll"><table class="tbl"><thead><tr><th>Nom</th><th>Type</th><th>E-mail</th><th>Téléphone</th><th>Statut</th><th class="r">Actions</th></tr></thead><tbody>
      <?php if(!$partners): ?><tr><td colspan="6" class="empty-row">Aucun partenaire enregistré.</td></tr><?php endif; ?>
      <?php foreach($partners as $p): ?><tr>
        <td class="partner-name"><?= e($p['name']) ?></td><td><?= e($p['type']) ?></td><td><?= e($p['email']) ?></td><td><?= e($p['phone']??'—') ?></td><td><?= chip($p['status']) ?></td>
        <td class="r actions-cell"><a class="act" href="<?= e(url('admin-partner-form',['id'=>$p['id']])) ?>">Modifier</a><form class="inline-delete" method="post" action="<?= e(url('admin-partner-delete')) ?>" onsubmit="return confirm('Supprimer ce partenaire ?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  </section>

  <section class="card partnership-form-card">
    <div class="section-heading"><h2>Ajouter un partenariat</h2><p>Chaque partenariat est rattaché à un partenaire existant.</p></div>
    <?php if(!empty($errors['general'])): ?><p class="form-error"><?= e($errors['general']) ?></p><?php endif; ?>
    <form class="partnership-grid" method="post" action="<?= e(url('admin-partners')) ?>" data-validate="partnership">
      <?= csrfField() ?><input type="hidden" name="action" value="create_partnership">
      <label>Partenaire
        <select name="partenaire_id" required><option value="">Choisir un partenaire</option><?php foreach($partners as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (string)$form['partenaire_id']===(string)$p['id']?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
        <small class="field-error"><?= e($errors['partenaire_id']??'') ?></small>
      </label>
      <label>Titre du partenariat
        <input name="title" maxlength="120" required value="<?= e($form['title']) ?>">
        <small class="field-error"><?= e($errors['title']??'') ?></small>
      </label>
      <label>Date de début
        <input type="date" name="start_date" required value="<?= e($form['start_date']) ?>">
        <small class="field-error"><?= e($errors['start_date']??'') ?></small>
      </label>
      <label>Date de fin
        <input type="date" name="end_date" required value="<?= e($form['end_date']) ?>">
        <small class="field-error"><?= e($errors['end_date']??'') ?></small>
      </label>
      <label>Budget (DT)
        <input type="number" name="budget_dt" min="0" max="99999999.999" step="0.001" required value="<?= e($form['budget_dt']) ?>">
        <small class="field-error"><?= e($errors['budget_dt']??'') ?></small>
      </label>
      <label>Statut
        <select name="status" required><?php foreach($statuses as $status): ?><option value="<?= e($status) ?>" <?= $form['status']===$status?'selected':'' ?>><?= e($status) ?></option><?php endforeach; ?></select>
        <small class="field-error"><?= e($errors['status']??'') ?></small>
      </label>
      <label class="field-full">Description
        <textarea name="description" rows="3"><?= e($form['description']) ?></textarea>
      </label>
      <div class="form-submit field-full"><button class="btn-add" type="submit">+ Ajouter le partenariat</button></div>
    </form>
  </section>

  <section class="card tcard alt partnership-list-card">
    <div class="list-heading"><h2>Liste des partenariats</h2><p><?= count($partnerships) ?> partenariat(s) enregistré(s).</p></div>
    <div class="t-scroll"><table class="tbl"><thead><tr><th>Partenaire</th><th>Titre</th><th>Période</th><th>Budget (DT)</th><th>Statut</th><th class="r">Actions</th></tr></thead><tbody>
      <?php if(!$partnerships): ?><tr><td colspan="6" class="empty-row">Aucun partenariat enregistré.</td></tr><?php endif; ?>
      <?php foreach($partnerships as $p): ?><tr>
        <td class="partner-name"><?= e($p['partenaire_name']) ?></td><td><?= e($p['title']) ?></td><td class="period-cell"><?= e($p['start_date']) ?> <span>→</span> <?= e($p['end_date']) ?></td><td><?= number_format((float)$p['budget_dt'],3,',',' ') ?></td><td><?= chip($p['status']) ?></td>
        <td class="r actions-cell"><a class="act" href="<?= e(url('admin-partnership-form',['id'=>$p['id']])) ?>">Modifier</a><form class="inline-delete" method="post" action="<?= e(url('admin-partnership-delete')) ?>" onsubmit="return confirm('Supprimer ce partenariat ?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
</section>
