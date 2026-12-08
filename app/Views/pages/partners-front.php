<link rel="stylesheet" href="<?= e(asset('css/partners-module.css')) ?>?v=20261207-5">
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
    <div class="partner-detail-actions">
      <button type="button" class="partner-detail-return" data-partner-back>← Retour à la liste</button>
    </div>
  </div>
</dialog>

<?php
// Aides d'affichage de la liste des partenariats
$moisCourts = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
$fmtDate = function (?string $d) use ($moisCourts): string {
    $t = $d ? strtotime($d) : false;
    return $t ? date('d', $t) . ' ' . $moisCourts[(int)date('n', $t) - 1] . ' ' . date('Y', $t) : '—';
};
$fmtBudget = function ($v): string {
    return number_format((float)$v, 3, '.', ' ');
};
$initialsOf = function (string $name): string {
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) >= 2) return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
    return mb_strtoupper(mb_substr($name, 0, 2));
};
$statusClass = function (string $s): string {
    $s = mb_strtolower($s);
    if (str_contains($s, 'cours')) return 'is-active';
    if (str_contains($s, 'termin')) return 'is-done';
    return 'is-pending';
};
$nbPartnerships = count($partnerships);
?>
<section class="wrap partnerships-front" id="partnershipsSection">
  <div class="pship-toolbar">
    <div class="pship-heading">
      <h2>Liste des partenariats <span class="pship-badge" id="pshipCount"><?= $nbPartnerships ?> enregistré<?= $nbPartnerships > 1 ? 's' : '' ?></span></h2>
      <p>Suivi des contrats, périodes et budgets alloués.</p>
    </div>
    <div class="pship-controls">
      <label class="pship-search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" id="pshipSearch" placeholder="Rechercher un partenariat..." aria-label="Rechercher un partenariat">
      </label>
      <details class="pship-filter" id="pshipFilter">
        <summary>
          <span class="pship-filter-label">Tous les statuts</span>
          <span class="pship-filter-value" id="pshipFilterValue">Tous</span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </summary>
        <div class="pship-filter-menu">
          <?php foreach ($partnershipStatuses as $st): ?>
            <label><input type="checkbox" value="<?= e($st) ?>" checked> <span><?= e($st) ?></span></label>
          <?php endforeach; ?>
        </div>
      </details>
    </div>
  </div>

  <?php if (!$partnerships): ?>
    <div class="note">Aucun partenariat n'est disponible pour le moment.</div>
  <?php else: ?>
    <div class="pship-list" id="pshipList">
      <?php foreach ($partnerships as $ps): ?>
        <article class="pship-card"
          data-status="<?= e($ps['status']) ?>"
          data-search="<?= e(mb_strtolower($ps['title'] . ' ' . $ps['partenaire_name'] . ' ' . ($ps['partenaire_type'] ?? '') . ' ' . ($ps['description'] ?? ''))) ?>">
          <div class="pship-avatar" aria-hidden="true"><?= e($initialsOf((string)$ps['partenaire_name'])) ?></div>
          <div class="pship-main">
            <h3><?= e($ps['title']) ?></h3>
            <?php if (!empty($ps['partenaire_type'])): ?><span class="pship-type"><?= e($ps['partenaire_type']) ?></span><?php endif; ?>
            <p class="pship-partner">Partenaire : <?= e($ps['partenaire_name']) ?></p>
          </div>
          <div class="pship-col">
            <span class="pship-label">Période</span>
            <span class="pship-period">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/></svg>
              <?= e($fmtDate($ps['start_date'])) ?> <span aria-hidden="true">→</span> <?= e($fmtDate($ps['end_date'])) ?>
            </span>
          </div>
          <div class="pship-col">
            <span class="pship-label">Budget (DT)</span>
            <strong class="pship-budget"><?= e($fmtBudget($ps['budget_dt'])) ?></strong>
          </div>
          <span class="pship-status <?= $statusClass((string)$ps['status']) ?>"><i></i><?= e($ps['status']) ?></span>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="note" id="pshipEmpty" hidden>Aucun partenariat ne correspond à votre recherche.</div>
  <?php endif; ?>
</section>

<section class="wrap partner-request-section" id="partnerRequest">
  <div class="partner-request-intro">
    <span class="partner-request-kicker">Construisons ensemble</span>
    <h2>Devenez partenaire d’AQUINTIQ</h2>
    <p>Vous représentez une coopérative, une entreprise ou une institution ? Envoyez-nous votre demande. Notre équipe l’étudiera avant toute publication dans l’annuaire.</p>
  </div>
  <?php if (!empty($flash)): ?><div class="flash <?= $flash['type']==='ok'?'ok':'err' ?>"><?= e($flash['text']) ?></div><?php endif; ?>
  <form class="partner-request-form" method="post" action="<?= e(url('partners')) ?>#partnerRequest">
    <?= csrfField() ?><input type="hidden" name="action" value="submit_partner_request">
    <?php if (!empty($requestErrors['general'])): ?><p class="partner-request-error full"> <?= e($requestErrors['general']) ?> </p><?php endif; ?>
    <label>Nom de l’organisation *<input name="name" maxlength="100" required placeholder="Ex. : Coopérative El Amal" value="<?= e($requestData['name'] ?? '') ?>"><small><?= e($requestErrors['name'] ?? '') ?></small></label>
    <label>Type d’organisation *<select name="type" required><?php foreach (['Coopérative','Fournisseur','École','Institution','Autre'] as $type): ?><option value="<?= e($type) ?>" <?= ($requestData['type'] ?? 'Autre')===$type?'selected':'' ?>><?= e($type) ?></option><?php endforeach; ?></select><small><?= e($requestErrors['type'] ?? '') ?></small></label>
    <label>Adresse e-mail *<input type="email" name="email" maxlength="120" required placeholder="contact@exemple.tn" value="<?= e($requestData['email'] ?? '') ?>"><small><?= e($requestErrors['email'] ?? '') ?></small></label>
    <label>Téléphone<input name="phone" maxlength="20" placeholder="+216 ..." value="<?= e($requestData['phone'] ?? '') ?>"><small><?= e($requestErrors['phone'] ?? '') ?></small></label>
    <label>Adresse<input name="address" maxlength="255" placeholder="Ville, adresse..." value="<?= e($requestData['address'] ?? '') ?>"></label>
    <label>Site web<input type="url" name="url" maxlength="200" placeholder="https://exemple.tn" value="<?= e($requestData['url'] ?? '') ?>"><small><?= e($requestErrors['url'] ?? '') ?></small></label>
    <label class="full">Présentez votre proposition<textarea name="message" rows="4" maxlength="1500" placeholder="Parlez-nous de votre organisation et de la collaboration envisagée..."><?= e($requestData['message'] ?? '') ?></textarea><small><?= e($requestErrors['message'] ?? '') ?></small></label>
    <div class="partner-request-submit full"><span><strong>Validation par notre équipe</strong><small>Votre demande reste privée jusqu’à son approbation.</small></span><button type="submit">Envoyer ma demande <span aria-hidden="true">→</span></button></div>
  </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const cards = Array.from(document.querySelectorAll('.pship-card'));
  if (!cards.length) return;
  const search = document.getElementById('pshipSearch');
  const filter = document.getElementById('pshipFilter');
  const boxes = Array.from(filter.querySelectorAll('input[type=checkbox]'));
  const value = document.getElementById('pshipFilterValue');
  const empty = document.getElementById('pshipEmpty');

  function apply() {
    const q = search.value.trim().toLowerCase();
    const checked = boxes.filter(b => b.checked).map(b => b.value);
    let visible = 0;
    cards.forEach(c => {
      const ok = checked.includes(c.dataset.status) && (!q || c.dataset.search.includes(q));
      c.hidden = !ok;
      if (ok) visible++;
    });
    empty.hidden = visible > 0;
    value.textContent = checked.length === boxes.length ? 'Tous' : (checked.length ? checked.join(', ') : 'Aucun');
  }
  search.addEventListener('input', apply);
  boxes.forEach(b => b.addEventListener('change', apply));
  document.addEventListener('click', e => { if (!filter.contains(e.target)) filter.open = false; });
  apply();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const dialog = document.getElementById('partnerDetailsDialog');
  if (!dialog) return;
  const byId = id => document.getElementById(id);
  const fields = {
    name: byId('partnerDetailName'), type: byId('partnerDetailType'),
    email: byId('partnerDetailEmail'), phone: byId('partnerDetailPhone'),
    address: byId('partnerDetailAddress')
  };
  document.querySelectorAll('.partner-card').forEach(card => {
    card.addEventListener('click', function () {
      Object.entries(fields).forEach(([key, node]) => node.textContent = this.dataset[key] || 'Non renseigné');
      dialog.showModal();
    });
  });
  dialog.querySelector('.partner-details-close').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
});
</script>
