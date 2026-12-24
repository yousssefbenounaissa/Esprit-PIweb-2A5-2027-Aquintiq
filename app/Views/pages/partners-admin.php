<link rel="stylesheet" href="<?= e(asset('css/partners-module.css')) ?>?v=20261207-5">
<?php
$types=['Coopérative','Fournisseur','École','Institution','Autre'];
?>
<section class="content partners-page">
  <div class="page-title mod-title">
    <span class="mod-ic"><?= icon('handshake',28) ?></span>
    <div><h1>Partenaires</h1><p>Coopératives, fournisseurs et écoles qui accompagnent AQUINTIQ : annuaire et conventions.</p></div>
  </div>
  <?php if($flash): ?><div class="flash <?= $flash['type']==='ok'?'ok':'err' ?>"><?= e($flash['text']) ?></div><?php endif; ?>

  <section class="partner-requests-panel" id="partnerRequestsTable">
    <div class="partner-requests-heading">
      <div class="partner-requests-title-wrap">
        <span class="partner-request-bell" aria-hidden="true">♟</span>
        <div><h2>Demande de partenaires</h2><p>Examinez et validez les propositions reçues depuis le Front Office.</p></div>
      </div>
      <a class="partner-requests-view-all" href="#partnerRequestsTable">Voir toutes <span aria-hidden="true">→</span></a>
    </div>
    <div class="partner-request-countline"><span><?= count(array_filter($partnerRequests, fn($r) => $r['status']==='En attente')) ?> en attente</span></div>
    <div class="partner-requests-table-wrap">
      <table class="partner-requests-table">
        <thead><tr><th>#</th><th>Entreprise</th><th>Objet</th><th>Date</th><th>Statut</th><th class="request-actions-heading">Actions</th></tr></thead>
        <tbody>
          <?php if (empty($partnerRequests)): ?>
            <tr><td colspan="6" class="partner-requests-empty">Aucune demande pour le moment.</td></tr>
          <?php else: ?>
            <?php foreach ($partnerRequests as $index => $request): ?>
              <?php $requestStatusClass = $request['status']==='En attente'?'pending':($request['status']==='Approuvée'?'approved':'rejected'); ?>
              <tr>
                <td class="request-number"><?= $index + 1 ?></td>
                <td>
                  <button type="button" class="request-company request-company-details" data-request-details
                    data-name="<?= e($request['name'] ?? '') ?>"
                    data-type="<?= e($request['type'] ?? '') ?>"
                    data-email="<?= e($request['email'] ?? '') ?>"
                    data-phone="<?= e($request['phone'] ?? '') ?>"
                    data-address="<?= e($request['address'] ?? '') ?>"
                    data-url="<?= e($request['url'] ?? '') ?>"
                    data-message="<?= e($request['message'] ?? '') ?>"
                    data-date="<?= e(date('d/m/Y à H:i', strtotime($request['created_at']))) ?>"
                    data-status="<?= e($request['status'] ?? '') ?>"><?= e($request['name'] ?? '') ?></button>
                  <small class="request-company-type"><?= e($request['type'] ?? '') ?> · <span class="request-details-hint">Voir les détails</span></small>
                </td>
                <td class="request-subject">Demande de partenaires</td>
                <td class="request-date"><?= e(date('d/m/Y', strtotime($request['created_at']))) ?></td>
                <td><span class="partner-request-status <?= $requestStatusClass ?>"><?= e($request['status']) ?></span></td>
                <td class="request-actions-cell">
                  <a class="act" href="<?= e(url('admin-partner-request-form',['id'=>$request['id']])) ?>">Modifier</a>
                  <?php if ($request['status']==='En attente'): ?>
                    <form method="post" action="<?= e(url('admin-partners')) ?>" onsubmit="return confirm('Approuver cette demande et ajouter ce partenaire à l’annuaire ?')"><?= csrfField() ?><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><input type="hidden" name="action" value="approve_partner_request"><button class="request-icon-btn approve" type="submit" aria-label="Approuver la demande" title="Approuver">✓</button></form>
                    <form method="post" action="<?= e(url('admin-partners')) ?>" onsubmit="return confirm('Refuser cette demande ?')"><?= csrfField() ?><input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>"><input type="hidden" name="action" value="reject_partner_request"><button class="request-icon-btn reject" type="submit" aria-label="Refuser la demande" title="Refuser">×</button></form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>


  <dialog class="partner-request-details-dialog" id="partnerRequestDetailsDialog" aria-labelledby="requestDetailTitle">
    <div class="partner-request-details-box">
      <button type="button" class="partner-details-close" data-request-close aria-label="Fermer">×</button>
      <span class="partner-request-detail-kicker">Dossier de candidature</span>
      <h2 id="requestDetailTitle">Détails de la demande</h2>
      <div class="partner-request-detail-grid">
        <div><span>Nom de l’organisation</span><strong id="requestDetailName">—</strong></div>
        <div><span>Type d’organisation</span><strong id="requestDetailType">—</strong></div>
        <div><span>Adresse e-mail</span><a id="requestDetailEmail" href="#">—</a></div>
        <div><span>Téléphone</span><a id="requestDetailPhone" href="#">—</a></div>
        <div><span>Adresse</span><strong id="requestDetailAddress">—</strong></div>
        <div><span>Site web</span><a id="requestDetailUrl" href="#" target="_blank" rel="noopener noreferrer">—</a></div>
        <div><span>Date de réception</span><strong id="requestDetailDate">—</strong></div>
        <div><span>Statut</span><strong id="requestDetailStatus">—</strong></div>
        <div class="request-detail-message"><span>Présentez votre proposition</span><p id="requestDetailMessage">Aucune proposition fournie.</p></div>
      </div>
      <div class="partner-request-detail-footer"><button type="button" class="btn-sec" data-request-close>Fermer</button></div>
    </div>
  </dialog>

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
    <form class="partnership-grid" method="post" action="<?= e(url('admin-partners')) ?>" data-validate="partnership" novalidate>
      <?= csrfField() ?><input type="hidden" name="action" value="create_partnership">
      <label>Partenaire
        <select name="partner_id"><option value="">Choisir un partenaire</option><?php foreach($partners as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (string)$form['partner_id']===(string)$p['id']?'selected':'' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
        <small class="field-error"><?= e($errors['partner_id']??'') ?></small>
      </label>
      <label>Titre du partenariat
        <input name="title" maxlength="120" value="<?= e($form['title']) ?>">
        <small class="field-error"><?= e($errors['title']??'') ?></small>
      </label>
      <label>Date de début
        <input type="date" name="start_date" value="<?= e($form['start_date']) ?>">
        <small class="field-error"><?= e($errors['start_date']??'') ?></small>
      </label>
      <label>Date de fin
        <input type="date" name="end_date" value="<?= e($form['end_date']) ?>">
        <small class="field-error"><?= e($errors['end_date']??'') ?></small>
      </label>
      <label>Budget (DT)
        <input type="text" inputmode="decimal" name="budget_dt" value="<?= e($form['budget_dt']) ?>">
        <small class="field-error"><?= e($errors['budget_dt']??'') ?></small>
      </label>
      <label>Statut
        <select name="status"><?php foreach($statuses as $status): ?><option value="<?= e($status) ?>" <?= $form['status']===$status?'selected':'' ?>><?= e($status) ?></option><?php endforeach; ?></select>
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
        <td class="partner-name"><?= e($p['partner_name']) ?></td><td><?= e($p['title']) ?></td><td class="period-cell"><?= e($p['start_date']) ?> <span>→</span> <?= e($p['end_date']) ?></td><td><?= number_format((float)$p['budget_dt'],3,',',' ') ?></td><td><?= chip($p['status']) ?></td>
        <td class="r actions-cell"><a class="act" href="<?= e(url('admin-partnership-form',['id'=>$p['id']])) ?>">Modifier</a><form class="inline-delete" method="post" action="<?= e(url('admin-partnership-delete')) ?>" onsubmit="return confirm('Supprimer ce partenariat ?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
</section>
