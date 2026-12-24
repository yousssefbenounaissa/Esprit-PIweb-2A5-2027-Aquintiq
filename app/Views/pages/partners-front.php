<link rel="stylesheet" href="<?= e(asset('css/partners-module.css')) ?>?v=20261224-1">
<header class="page-head mod-head">
  <div class="wrap">
    <span class="mod-ic"><?= icon('handshake', 40) ?></span>
    <h1>Nos partenaires</h1>
    <p class="lead">Les coopératives, fournisseurs et établissements qui accompagnent AQUINTIQ.</p>
  </div>
</header>

<section class="wrap partners-front">
  <div class="partners-front-heading">
    <div>
      <h2>Liste des partenaires</h2>
      <p><?= count($partners) ?> partenaire(s) actif(s) — cliquez sur un partenaire pour voir ses coordonnées.</p>
    </div>
  </div>

  <?php if (!$partners): ?>
    <div class="note">Aucun partenaire actif n'est disponible pour le moment.</div>
  <?php else: ?>
    <div class="partner-cards">
      <?php foreach ($partners as $p): ?>
        <?php
          $logo = trim((string)($p['logo'] ?? ''));
          $logoUrl = '';
          if ($logo !== '') {
              if (preg_match('~^https?://~i', $logo)) $logoUrl = $logo;
              elseif (str_starts_with($logo, '/')) $logoUrl = $logo;
              elseif (str_starts_with($logo, 'uploads/')) $logoUrl = rtrim(BASE_URL, '/') . '/' . $logo;
              else $logoUrl = asset($logo);
          }
          $initials = mb_strtoupper(mb_substr(trim((string)$p['name']), 0, 2));
        ?>
        <button class="partner-card" type="button"
          data-name="<?= e($p['name']) ?>"
          data-logo="<?= e($logoUrl) ?>"
          data-description="<?= e($p['description'] ?? '') ?>"
          data-advantages="<?= e($p['advantages'] ?? '') ?>"
          data-type="<?= e($p['type']) ?>"
          data-email="<?= e($p['email']) ?>"
          data-phone="<?= e($p['phone'] ?? '') ?>"
          data-address="<?= e($p['address'] ?: 'Adresse non renseignée') ?>"
          data-description="<?= e($p['description'] ?? '') ?>"
          data-advantages="<?= e($p['advantages'] ?? '') ?>"
          data-partnerships="<?= e(json_encode($partnershipsByPartner[(int)$p['id']] ?? [], JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP)) ?>"
          aria-label="Voir les coordonnées de <?= e($p['name']) ?>">
          <span class="partner-card-logo">
            <?php if ($logoUrl !== ''): ?>
              <img src="<?= e($logoUrl) ?>" alt="Logo <?= e($p['name']) ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
              <span class="partner-logo-fallback" hidden><?= e($initials) ?></span>
            <?php else: ?>
              <span class="partner-logo-fallback"><?= e($initials) ?></span>
            <?php endif; ?>
          </span>
          <strong class="partner-card-name"><?= e($p['name']) ?></strong>
          <span class="partner-card-type"><?= e($p['type']) ?></span>
          <span class="partner-card-action"><span aria-hidden="true">◉</span> Voir les coordonnées <span aria-hidden="true">→</span></span>
        </button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Fiche détaillée du partenaire sélectionné -->
<dialog class="partner-details-dialog" id="partnerDetailsDialog" aria-labelledby="partnerDetailName">
  <div class="partner-details-box">
    <button type="button" class="partner-details-close" aria-label="Fermer">×</button>
    <button type="button" class="partner-details-back" data-partner-back>← Retour à la liste</button>
    <div class="partner-detail-hero">
      <div class="partner-detail-logo" id="partnerDetailLogoWrap"><img id="partnerDetailLogo" alt=""></div>
      <div><span class="partner-detail-kicker">Notre réseau AQUINTIQ</span><h2 id="partnerDetailName"></h2><span class="partner-card-type" id="partnerDetailType"></span></div>
    </div>
    <p class="partner-detail-description" id="partnerDetailDescription"></p>
    <section class="partner-detail-info" aria-label="Informations du partenaire">
      <div><span>✉</span><p><strong>Email</strong><a id="partnerDetailEmail" href="#">—</a></p></div>
      <div><span>☎</span><p><strong>Téléphone</strong><a id="partnerDetailPhone" href="#">—</a></p></div>
      <div><span>⌖</span><p><strong>Adresse</strong><span id="partnerDetailAddress">—</span></p></div>
    </section>
    <section class="partner-detail-advantages"><h3>★ Avantages du partenariat</h3><ul id="partnerDetailAdvantages"><li>Collaboration et échange d’expertise</li><li>Opportunités de développement</li></ul></section>
    <section class="partner-detail-partnerships"><h3>🤝 Liste des partenariats</h3><div id="partnerDetailPartnerships"><p class="note">Aucun partenariat enregistré pour ce partenaire.</p></div></section>
    <div class="partner-detail-actions">
      <button type="button" class="partner-detail-return" data-partner-back>← Retour à la liste</button>
    </div>
  </div>
</dialog>

<section class="wrap partner-request-section" id="partnerRequest">
  <div class="partner-request-intro">
    <span class="partner-request-kicker">Construisons ensemble</span>
    <h2>Devenez partenaire d’AQUINTIQ</h2>
    <p>Vous représentez une coopérative, une entreprise ou une institution ? Envoyez-nous votre demande. Notre équipe l’étudiera avant toute publication dans l’annuaire.</p>
  </div>
  <?php if (!empty($flash)): ?><div class="flash <?= $flash['type']==='ok'?'ok':'err' ?>"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if (!empty($requestReference) && !empty($requestEditCode)): ?>
    <div class="partner-edit-code" role="status" aria-live="polite">
      <h3>Votre demande a été envoyée avec succès !</h3>
      <p>Conservez ces deux informations : elles vous permettront de modifier votre demande ultérieurement.</p>
      <p><strong>Numéro de demande :</strong> <b><?= (int)$requestReference ?></b></p>
      <p><strong>Code secret de modification (10 caractères) :</strong> <b><?= e($requestEditCode) ?></b></p>
      <small>Ce code est généré automatiquement. Il ne sera affiché qu’une seule fois : gardez-le dans un endroit sûr.</small>
    </div>
  <?php endif; ?>
  <form class="partner-request-form" data-validate="request" novalidate method="post" action="<?= e(url('partners')) ?>#partnerRequest">
    <?= csrfField() ?><input type="hidden" name="action" value="submit_partner_request">
    <?php if (!empty($requestErrors['general'])): ?><p class="partner-request-error full"> <?= e($requestErrors['general']) ?> </p><?php endif; ?>
    <label>Nom de l’organisation *<input name="name" maxlength="100" placeholder="Ex. : Coopérative El Amal" value="<?= e($requestData['name'] ?? '') ?>"><small class="field-error"><?= e($requestErrors['name'] ?? '') ?></small></label>
    <label>Type d’organisation *<select name="type"><?php foreach (['Coopérative','Fournisseur','École','Institution','Autre'] as $type): ?><option value="<?= e($type) ?>" <?= ($requestData['type'] ?? 'Autre')===$type?'selected':'' ?>><?= e($type) ?></option><?php endforeach; ?></select><small class="field-error"><?= e($requestErrors['type'] ?? '') ?></small></label>
    <label>Adresse e-mail *<input type="text" inputmode="email" name="email" maxlength="120" placeholder="contact@exemple.tn" value="<?= e($requestData['email'] ?? '') ?>"><small class="field-error"><?= e($requestErrors['email'] ?? '') ?></small></label>
    <label>Téléphone<input name="phone" inputmode="tel" maxlength="20" placeholder="+216 ..." value="<?= e($requestData['phone'] ?? '') ?>"><small class="field-error"><?= e($requestErrors['phone'] ?? '') ?></small></label>
    <label>Adresse<input name="address" maxlength="255" placeholder="Ville, adresse..." value="<?= e($requestData['address'] ?? '') ?>"></label>
    <label>Site web<input type="text" inputmode="url" name="url" maxlength="200" placeholder="https://exemple.tn" value="<?= e($requestData['url'] ?? '') ?>"><small class="field-error"><?= e($requestErrors['url'] ?? '') ?></small></label>
    <label class="full">Présentez votre proposition<textarea name="message" rows="4" maxlength="1500" placeholder="Parlez-nous de votre organisation et de la collaboration envisagée..."><?= e($requestData['message'] ?? '') ?></textarea><small class="field-error"><?= e($requestErrors['message'] ?? '') ?></small></label>
    <div class="partner-request-submit full"><span><strong>Validation par notre équipe</strong><small>Votre demande reste privée jusqu’à son approbation.</small></span><button type="submit">Envoyer ma demande <span aria-hidden="true">→</span></button></div>
  </form>
  <details class="partner-edit-request">
    <summary>Vous avez oublié une information ? Modifier une demande déjà envoyée</summary>
    <form class="partner-request-form" data-validate="request" novalidate method="post" action="<?= e(url('partners')) ?>#partnerRequest">
      <?= csrfField() ?><input type="hidden" name="action" value="update_partner_request">
      <label>Numéro de demande *<input type="text" inputmode="numeric" name="request_id"><small>Le numéro affiché après l’envoi de votre demande.</small></label>
      <label>Code secret de modification (10 caractères) *<input name="edit_code" maxlength="10" autocomplete="off"><small>Le code secret affiché une seule fois après l’envoi de votre demande.</small></label>
      <label>Nom de l’organisation *<input name="name" maxlength="100"></label>
      <label>Type d’organisation *<select name="type"><?php foreach (['Coopérative','Fournisseur','École','Institution','Autre'] as $type): ?><option value="<?= e($type) ?>"><?= e($type) ?></option><?php endforeach; ?></select></label>
      <label>Adresse e-mail *<input type="text" inputmode="email" name="email" maxlength="120"></label>
      <label>Téléphone<input name="phone" inputmode="tel" maxlength="20"></label><label>Adresse<input name="address" maxlength="255"></label>
      <label>Site web<input type="text" inputmode="url" name="url" maxlength="200"></label>
      <label class="full">Votre proposition<textarea name="message" rows="4" maxlength="1500"></textarea></label>
      <div class="partner-request-submit full"><span><strong>Modification sécurisée</strong><small>Une demande en attente ou approuvée peut être modifiée avec son code secret. Si elle est déjà approuvée, sa fiche sera aussi actualisée dans le Back Office.</small></span><button type="submit">Enregistrer les modifications →</button></div>
    </form>
  </details>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const dialog = document.getElementById('partnerDetailsDialog');
  if (!dialog) return;
  const byId = id => document.getElementById(id);
  const fields = {name:byId('partnerDetailName'),type:byId('partnerDetailType'),email:byId('partnerDetailEmail'),phone:byId('partnerDetailPhone'),address:byId('partnerDetailAddress')};
  const logoWrap=byId('partnerDetailLogoWrap'), logo=byId('partnerDetailLogo');
  const description=byId('partnerDetailDescription'), advantages=byId('partnerDetailAdvantages');
  const partnershipList=byId('partnerDetailPartnerships');
  document.querySelectorAll('.partner-card').forEach(card => card.addEventListener('click', function () {
    Object.entries(fields).forEach(([key,node]) => node.textContent=this.dataset[key]||'Non renseigné');
    const image=this.querySelector('.partner-card-logo img');
    if(image&&!image.hidden&&image.src){logo.src=image.src;logo.alt='Logo '+this.dataset.name;logoWrap.hidden=false;}else{logo.removeAttribute('src');logoWrap.hidden=true;}
    description.textContent=this.dataset.description||'';
    advantages.replaceChildren();
    (this.dataset.advantages||'Collaboration et échange d’expertise').split(/\r?\n/).filter(Boolean).forEach(item=>{const li=document.createElement('li');li.textContent=item;advantages.appendChild(li);});
    partnershipList.replaceChildren();
    let partnerships=[];try{partnerships=JSON.parse(this.dataset.partnerships||'[]');}catch(_){}
    if(!partnerships.length){const empty=document.createElement('p');empty.className='note';empty.textContent='Aucun partenariat enregistré pour ce partenaire.';partnershipList.appendChild(empty);}
    partnerships.forEach(item=>{
      const article=document.createElement('article');article.className='partner-detail-partnership-card';
      const title=document.createElement('h4');title.textContent=item.title||'Partenariat';
      const desc=document.createElement('p');desc.textContent=item.description||'';
      const period=document.createElement('small');period.textContent='Période : '+(item.start_date||'—')+' → '+(item.end_date||'—');
      const budget=document.createElement('p');budget.className='partner-detail-budget';
      const amount=Number(item.budget_dt||0);budget.textContent='Budget : '+amount.toLocaleString('fr-FR',{minimumFractionDigits:3,maximumFractionDigits:3})+' DT';
      const status=document.createElement('span');status.className='pship-status';status.textContent='Statut : '+(item.status||'Non renseigné');
      article.append(title,desc,period,budget,status);partnershipList.appendChild(article);
    });
    dialog.showModal();
  }));
  dialog.querySelector('.partner-details-close').addEventListener('click',()=>dialog.close());
  dialog.querySelectorAll('[data-partner-back]').forEach(button=>button.addEventListener('click',()=>dialog.close()));
  dialog.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});
});
</script>
