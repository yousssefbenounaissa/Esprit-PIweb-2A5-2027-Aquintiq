<?php
// Partenaires (Back Office) : demandes reçues (approuver / refuser), partenaires et partenariats (modifier / supprimer).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/PartnerController.php';
require_once __DIR__ . '/../../controllers/PartnershipController.php';
require_once __DIR__ . '/../../controllers/PartnerRequestController.php';

requireRole('Administrateur');
try {
    $requests     = (new PartnerRequestController())->getAllRequests();
    $partners     = (new PartnerController())->getAllPartners();
    $partnerships = (new PartnershipController())->getAllPartnerships();
} catch (PDOException $e) {
    $requests = $partners = $partnerships = [];
    flash('err', 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql (ou database/update-partenaires.sql).');
}
$flash = takeFlash();
$pending = count(array_filter($requests, fn($r) => $r['status'] === 'En attente'));
$rcls = ['En attente' => 'pending', 'Approuvée' => 'approved', 'Refusée' => 'rejected'];
$title = 'Admin – Partenaires | AQUINTIQ'; $currentPage = 'admin-partners';
require __DIR__ . '/partials/top.php';
?>
<section class="content partners-page">
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-title mod-title"><span class="mod-ic"><?= icon('handshake', 28) ?></span><div><h1>Partenaires</h1><p>Coopératives, fournisseurs et écoles qui accompagnent AQUINTIQ : annuaire et conventions.</p></div></div>

<section class="partner-requests-panel" id="partnerRequestsTable">
  <div class="partner-requests-heading">
    <div class="partner-requests-title-wrap"><div><h2>Demandes de partenariat</h2><p>Examinez et validez les propositions reçues depuis le Front Office.</p></div></div>
  </div>
  <div class="partner-request-countline"><span><?= $pending ?> en attente</span></div>
  <div class="partner-requests-table-wrap"><table class="partner-requests-table">
    <thead><tr><th>#</th><th>Organisation</th><th>Date</th><th>Statut</th><th class="request-actions-heading">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($requests as $i => $r): ?>
      <tr>
        <td class="request-number"><?= $i + 1 ?></td>
        <td>
          <button type="button" class="request-company request-company-details" data-request-details
            data-name="<?= e($r['name']) ?>" data-type="<?= e($r['type']) ?>" data-email="<?= e($r['email']) ?>" data-phone="<?= e((string) $r['phone']) ?>"
            data-address="<?= e((string) $r['address']) ?>" data-url="<?= e((string) $r['url']) ?>" data-message="<?= e((string) $r['message']) ?>"
            data-date="<?= e(date('d/m/Y à H:i', strtotime((string) $r['created_at']))) ?>" data-status="<?= e($r['status']) ?>"><?= e($r['name']) ?></button>
          <small class="request-company-type"><?= e($r['type']) ?> · <span class="request-details-hint">Voir les détails</span></small>
        </td>
        <td class="request-date"><?= e(date('d/m/Y', strtotime((string) $r['created_at']))) ?></td>
        <td><span class="partner-request-status <?= $rcls[$r['status']] ?? 'pending' ?>"><?= e($r['status']) ?></span></td>
        <td class="request-actions-cell">
          <?php if ($r['status'] === 'En attente'): ?>
          <form method="post" action="<?= e(url('admin-partner-request')) ?>" data-confirm="Approuver cette demande et ajouter ce partenaire à l’annuaire ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="approve"><button class="act" type="submit">Approuver</button></form>
          <form method="post" action="<?= e(url('admin-partner-request')) ?>" data-confirm="Refuser cette demande ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="reject"><button class="act link-del" type="submit">Refuser</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$requests): ?><tr><td colspan="5" class="partner-requests-empty">Aucune demande pour le moment.</td></tr><?php endif; ?>
    </tbody></table></div>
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
      <div class="request-detail-message"><span>Proposition</span><p id="requestDetailMessage">Aucune proposition fournie.</p></div>
    </div>
    <div class="partner-request-detail-footer"><button type="button" class="btn-sec" data-request-close>Fermer</button></div>
  </div>
</dialog>

<section class="card tcard partner-table-card">
  <div class="tcard-head"><h2>Liste des partenaires (<?= count($partners) ?>)</h2><a class="btn-add" href="<?= e(url('admin-partner-form')) ?>">+ Ajouter</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>Nom</th><th>Type</th><th>E-mail</th><th>Téléphone</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($partners as $p): ?>
      <tr>
        <td class="partner-name"><?= e($p['name']) ?></td><td><?= e($p['type']) ?></td><td><?= e((string) $p['email']) ?></td><td><?= e((string) ($p['phone'] ?: '—')) ?></td><td><?= chip($p['status']) ?></td>
        <td class="r actions-cell">
          <a class="act" href="<?= e(url('admin-partner-form', ['id' => (int) $p['id']])) ?>">Modifier</a>
          <form class="inline-delete" method="post" action="<?= e(url('admin-partner-delete')) ?>" data-confirm="Supprimer ce partenaire et ses partenariats ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="act link-del" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$partners): ?><tr><td colspan="6" class="empty-row">Aucun partenaire enregistré.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="card tcard alt partnership-list-card">
  <div class="tcard-head"><h2>Liste des partenariats (<?= count($partnerships) ?>)</h2><a class="btn-add" href="<?= e(url('admin-partnership-form')) ?>">+ Ajouter</a></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>Partenaire</th><th>Titre</th><th>Période</th><th>Budget</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($partnerships as $ps): ?>
      <tr>
        <td class="partner-name"><?= e($ps['partner_name']) ?></td><td><?= e($ps['title']) ?></td>
        <td class="period-cell"><?= e(date('d/m/Y', strtotime($ps['start_date']))) ?> <span>→</span> <?= e(date('d/m/Y', strtotime($ps['end_date']))) ?></td>
        <td><?= e(dt($ps['budget_dt'])) ?></td><td><?= chip($ps['status']) ?></td>
        <td class="r actions-cell">
          <a class="act" href="<?= e(url('admin-partnership-form', ['id' => (int) $ps['id']])) ?>">Modifier</a>
          <form class="inline-delete" method="post" action="<?= e(url('admin-partnership-delete')) ?>" data-confirm="Supprimer ce partenariat ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $ps['id'] ?>"><button class="act link-del" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$partnerships): ?><tr><td colspan="6" class="empty-row">Aucun partenariat enregistré.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script><script src="' . asset('js/partners.js') . '"></script>';   // confirmations (data-confirm) + fenêtre des demandes
require __DIR__ . '/partials/bottom.php';
