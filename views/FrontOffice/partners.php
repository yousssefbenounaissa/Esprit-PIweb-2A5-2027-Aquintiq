<?php
// Module Partenaires (Front Office) : annuaire des partenaires actifs (fiche détaillée), liste des partenariats (recherche + filtre) et formulaire « Devenir partenaire ».
// Les demandes sont enregistrées « En attente » : l'administrateur les approuve ou les refuse dans le Back Office.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnerController.php';
require_once __DIR__ . '/../../controllers/PartnershipController.php';
require_once __DIR__ . '/../../controllers/PartnerRequestController.php';

$requestC = new PartnerRequestController();
$errors = []; $d = $requestC->cleanInput([]);
$partners = $partnerships = []; $myPartner = null;
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid()) { flash('err', 'Session expirée, veuillez réessayer.'); redirect('partners'); }
        $d = $requestC->cleanInput($_POST);
        $errors = $requestC->validate($d);
        if (!$errors && trim((string) ($_POST['fax'] ?? '')) !== '') redirect('partners');   // champ piège (robots) : on fait comme si c'était envoyé
        if (!$errors && time() - (int) ($_SESSION['partner_request_at'] ?? 0) < 60) $errors['form'] = 'Patientez une minute avant d’envoyer une autre demande.';
        if (!$errors && $requestC->pendingExists($d['email'])) $errors['form'] = 'Une demande avec cette adresse e-mail est déjà en cours d’examen.';
        if (!$errors) {
            $requestC->addRequest($requestC->makeRequest($d));
            $_SESSION['partner_request_at'] = time();
            flash('ok', 'Votre demande a bien été envoyée. Elle sera examinée par notre équipe.');
            redirect('partners');   // POST → Redirect → GET
        }
    }
    $myPartner = !empty($_SESSION['user']) ? (new PartnerController())->getPartnerByUser((int) $_SESSION['user']['id']) : null;
    $partners = (new PartnerController())->getActivePartners();
    $partnerships = (new PartnershipController())->getPublicPartnerships();
} catch (PDOException $e) {
    $errors['form'] = 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql (ou database/update-partenaires.sql).';
}
$err = fn(string $k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '<small class="field-error"></small>';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$flash = takeFlash();
$mois = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
$fmtDate = function (?string $x) use ($mois): string { $t = $x ? strtotime($x) : false; return $t ? date('d', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t) : '—'; };
$statusClass = fn(string $s) => str_contains($s, 'cours') ? 'is-active' : (str_contains($s, 'min') ? 'is-done' : 'is-pending');
$title = 'Nos partenaires | AQUINTIQ'; $currentPage = 'partners';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head">
  <div class="wrap">
    <span class="mod-ic"><?= icon('handshake', 40) ?></span>
    <h1>Nos partenaires</h1>
    <p class="lead">Les coopératives, fournisseurs et établissements qui accompagnent AQUINTIQ.</p>
  </div>
</header>

<?php if ($myPartner): ?><div class="wrap" style="margin-top:1rem"><a class="btn btn-lime" href="<?= e(url('partner-edit')) ?>">Modifier ma fiche partenaire</a></div><?php endif; ?>
<?php if (!empty($flash) || !empty($errors['form'])): ?>
<div class="wrap"><div class="flash <?= !empty($errors['form']) ? 'err' : e($flash['type']) ?>" role="status"><?= e(!empty($errors['form']) ? $errors['form'] : $flash['text']) ?></div></div>
<?php endif; ?>

<section class="wrap partners-front">
  <div class="partner-main partner-main-logo"><span class="partner-tile"><img src="<?= asset('img/partners/esprit-ieee-sb.png') ?>" alt="ESPRIT IEEE Student Branch" title="ESPRIT IEEE Student Branch"></span></div>
  <div class="partners-front-heading"><div>
    <h2>Liste des partenaires</h2>
    <p><?= count($partners) ?> partenaire<?= count($partners) > 1 ? 's' : '' ?> actif<?= count($partners) > 1 ? 's' : '' ?> — cliquez sur un partenaire pour voir sa fiche.</p>
  </div></div>
  <?php if (!$partners): ?>
    <div class="note">Aucun partenaire actif n'est disponible pour le moment.</div>
  <?php else: ?>
    <div class="partner-cards">
      <?php foreach ($partners as $p): $logoUrl = partnerLogoUrl($p['logo'] ?? null); $initials = mb_strtoupper(mb_substr(trim((string) $p['name']), 0, 2)); ?>
        <button class="partner-card" type="button"
          data-name="<?= e($p['name']) ?>" data-logo="<?= e((string) $logoUrl) ?>" data-description="<?= e((string) ($p['description'] ?? '')) ?>"
          data-advantages="<?= e((string) ($p['advantages'] ?? '')) ?>" data-type="<?= e($p['type']) ?>" data-email="<?= e($p['email']) ?>"
          data-phone="<?= e((string) ($p['phone'] ?? '')) ?>" data-address="<?= e((string) ($p['address'] ?: 'Adresse non renseignée')) ?>" data-url="<?= e((string) ($p['url'] ?? '')) ?>"
          aria-label="Voir la fiche de <?= e($p['name']) ?>">
          <span class="partner-card-logo">
            <?php if ($logoUrl): ?>
              <img src="<?= e($logoUrl) ?>" alt="Logo <?= e($p['name']) ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
              <span class="partner-logo-fallback" hidden><?= e($initials) ?></span>
            <?php else: ?><span class="partner-logo-fallback"><?= e($initials) ?></span><?php endif; ?>
          </span>
          <strong class="partner-card-name"><?= e($p['name']) ?></strong>
          <span class="partner-card-type"><?= e($p['type']) ?></span>
          <span class="partner-card-action"><span aria-hidden="true">◉</span> Voir la fiche <span aria-hidden="true">→</span></span>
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
      <div id="partnerDetailUrlRow" hidden><span>🌐</span><p><strong>Site web</strong><a id="partnerDetailUrl" href="#" target="_blank" rel="noopener noreferrer">—</a></p></div>
    </section>
    <section class="partner-detail-advantages"><h3>★ Avantages du partenariat</h3><ul id="partnerDetailAdvantages"></ul></section>
    <div class="partner-detail-actions"><button type="button" class="partner-detail-return" data-partner-back>← Retour à la liste</button></div>
  </div>
</dialog>

<section class="wrap partnerships-front" id="partnershipsSection">
  <div class="pship-toolbar">
    <div class="pship-heading">
      <h2>Liste des partenariats <span class="pship-badge"><?= count($partnerships) ?> enregistré<?= count($partnerships) > 1 ? 's' : '' ?></span></h2>
      <p>Suivi des contrats, périodes et budgets alloués.</p>
    </div>
    <div class="pship-controls">
      <label class="pship-search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" id="pshipSearch" placeholder="Rechercher un partenariat..." aria-label="Rechercher un partenariat">
      </label>
      <details class="pship-filter" id="pshipFilter">
        <summary><span class="pship-filter-label">Statuts</span><span class="pship-filter-value" id="pshipFilterValue">Tous</span></summary>
        <div class="pship-filter-menu">
          <?php foreach (Partnership::STATUSES as $st): ?><label><input type="checkbox" value="<?= e($st) ?>" checked> <span><?= e($st) ?></span></label><?php endforeach; ?>
        </div>
      </details>
    </div>
  </div>
  <?php if (!$partnerships): ?>
    <div class="note">Aucun partenariat n'est disponible pour le moment.</div>
  <?php else: ?>
    <div class="pship-list" id="pshipList">
      <?php foreach ($partnerships as $ps): ?>
        <article class="pship-card" data-status="<?= e($ps['status']) ?>" data-search="<?= e(mb_strtolower($ps['title'] . ' ' . $ps['partner_name'] . ' ' . $ps['partner_type'] . ' ' . ($ps['description'] ?? ''))) ?>">
          <div class="pship-avatar" aria-hidden="true"><?= e(initials((string) $ps['partner_name'])) ?></div>
          <div class="pship-main">
            <h3><?= e($ps['title']) ?></h3>
            <span class="pship-type"><?= e($ps['partner_type']) ?></span>
            <p class="pship-partner">Partenaire : <?= e($ps['partner_name']) ?></p>
          </div>
          <div class="pship-col"><span class="pship-label">Période</span><span class="pship-period"><?= e($fmtDate($ps['start_date'])) ?> <span aria-hidden="true">→</span> <?= e($fmtDate($ps['end_date'])) ?></span></div>
          <div class="pship-col"><span class="pship-label">Budget</span><strong class="pship-budget"><?= e(dt($ps['budget_dt'])) ?></strong></div>
          <span class="pship-status <?= $statusClass((string) $ps['status']) ?>"><i></i><?= e($ps['status']) ?></span>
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
  <form class="partner-request-form" method="post" action="<?= e(url('partners')) ?>#partnerRequest" data-validate novalidate>
    <?= csrfField() ?>
    <label>Nom de l’organisation *<input name="name" maxlength="100" required data-label="Le nom" data-min="2" data-max="100" placeholder="Ex. : Coopérative El Amal" value="<?= e($d['name']) ?>" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
    <label>Type d’organisation *<select name="type" required data-label="Le type"><?php foreach (Partner::TYPES as $t): ?><option value="<?= e($t) ?>" <?= $d['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select><?= $err('type') ?></label>
    <label>Adresse e-mail *<input type="email" name="email" maxlength="120" required data-label="L’e-mail" data-type="email" placeholder="contact@exemple.tn" value="<?= e($d['email']) ?>" class="<?= $cls('email') ?>"><?= $err('email') ?></label>
    <label>Téléphone<input name="phone" maxlength="20" data-label="Le téléphone" data-type="phone" placeholder="+216 ..." value="<?= e($d['phone']) ?>" class="<?= $cls('phone') ?>"><?= $err('phone') ?></label>
    <label>Adresse<input name="address" maxlength="255" data-label="L’adresse" data-max="255" placeholder="Ville, adresse..." value="<?= e($d['address']) ?>"><?= $err('address') ?></label>
    <label>Site web<input type="url" name="url" maxlength="200" data-label="Le site web" data-max="200" placeholder="https://exemple.tn" value="<?= e($d['url']) ?>" class="<?= $cls('url') ?>"><?= $err('url') ?></label>
    <label class="full">Présentez votre proposition<textarea name="message" rows="4" maxlength="1500" data-label="Le message" data-max="1500" placeholder="Parlez-nous de votre organisation et de la collaboration envisagée..."><?= e($d['message']) ?></textarea><?= $err('message') ?></label>
    <input type="text" name="fax" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;height:0;width:0;opacity:0">
    <div class="partner-request-submit full"><span><strong>Validation par notre équipe</strong><small>Votre demande reste privée jusqu’à son approbation.</small></span><button type="submit">Envoyer ma demande <span aria-hidden="true">→</span></button></div>
  </form>
</section>
<?php
$extraScripts = '<script src="' . asset('js/validate.js') . '"></script><script src="' . asset('js/partners.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
