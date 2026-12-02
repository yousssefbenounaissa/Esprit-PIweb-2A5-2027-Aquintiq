<?php
/** Front Office – Partage d'équipements.
 *  Variables : $tab, $me, $q, $type, $today, $items, $bookings, $edit, $bookEq, $editBk, $flash, $old, $errors */
$TYPES   = \App\Models\Equipment::TYPES;
$ESTATUS = \App\Models\Equipment::STATUSES;
$MAXDAYS = \App\Models\Booking::MAX_DAYS;
$MAXRATE = \App\Models\Equipment::MAX_RATE;
$uid     = $me ? (int) $me['id'] : 0;

$f   = fn(string $k, ?array $row) => array_key_exists($k, $old) ? $old[$k] : ($row[$k] ?? '');
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($errors[$k]) ? 'invalid' : '';
$dt  = fn($v) => number_format((float) $v, 3, ',', ' ') . ' DT';
$bChip = fn(string $s) => '<span class="chip ' . ['Confirmée' => 'ok', 'En attente' => 'info', 'Terminée' => 'off', 'Annulée' => 'off'][$s] . '">' . e($s) . '</span>';
$eChip = fn(string $s) => '<span class="chip ' . ['Disponible' => 'ok', 'Loué' => 'info', 'Maintenance' => 'off'][$s] . '">' . e($s) . '</span>';
/** Petit formulaire POST d'une seule action (bouton) */
$btn = function (string $action, int $id, string $label, string $class = '', string $confirm = ''): string {
    return '<form class="inline-form" method="post" action="' . e(url('equipment')) . '"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
         . csrfField() . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
         . '<button class="act link-btn ' . e($class) . '" type="submit">' . e($label) . '</button></form>';
};
$tabs = ['catalogue' => 'Catalogue', 'mine' => 'Mes équipements', 'bookings' => 'Mes réservations', 'requests' => 'Demandes reçues'];
?>
<link rel="stylesheet" href="<?= asset('css/equipment.css') ?>">
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('tool', 40) ?></span><h1>Partage d’équipements</h1>
  <p class="lead">Prêtez ou louez du matériel entre agriculteurs de la région : tracteurs, pulvérisateurs, pompes…</p></div></header>

<section class="wrap eq">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

  <nav class="eq-tabs" aria-label="Sections du module">
    <?php foreach ($tabs as $k => $label): if ($k !== 'catalogue' && !$me) continue; ?>
      <a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= e(url('equipment' . ($k === 'catalogue' ? '' : '&tab=' . $k))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <?php if (!$me): ?><a class="eq-login" href="<?= e(url('login')) ?>">Connectez-vous pour réserver ou proposer du matériel</a><?php endif; ?>
  </nav>

<?php /* ============================== CATALOGUE ============================== */ if ($tab === 'catalogue'): ?>

  <?php if ($bookEq): ?>
  <div class="eq-panel" id="book">
    <h2>Réserver « <?= e($bookEq['name']) ?> »</h2>
    <p class="eq-sub"><?= e($bookEq['type'] ?? '') ?> · <?= $dt($bookEq['daily_rate_dt']) ?> par jour · <?= $eChip($bookEq['status']) ?></p>
    <?php if ($bookEq['status'] === 'Maintenance'): ?>
      <p class="flash err">Cet équipement est en maintenance : réservation impossible pour le moment.</p>
    <?php else: ?>
    <form class="form" method="post" action="<?= e(url('equipment')) ?>" data-eq-validate data-booking data-rate="<?= e((string) $bookEq['daily_rate_dt']) ?>" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="bk-create">
      <input type="hidden" name="equipment_id" value="<?= (int) $bookEq['id'] ?>">
      <div class="row2">
        <label>Du<input type="date" name="start_date" min="<?= e($today) ?>" value="<?= e((string) $f('start_date', null)) ?>" required data-label="La date de début" data-type="date" data-not-past="<?= e($today) ?>" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
        <label>Au<input type="date" name="end_date" min="<?= e($today) ?>" value="<?= e((string) $f('end_date', null)) ?>" required data-label="La date de fin" data-type="date" data-after="start_date" data-max-days="<?= $MAXDAYS ?>" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
      </div>
      <?= $err('equipment_id') ?><?= $err('renter_id') ?>
      <p class="eq-total" data-total></p>
      <button class="btn btn-green" type="submit">Envoyer la demande</button>
      <a class="btn-link" href="<?= e(url('equipment')) ?>">Annuler</a>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <form class="eq-filter" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="page" value="equipment">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher : tracteur, pompe, propriétaire…" aria-label="Rechercher">
    <select name="type" aria-label="Type"><option value="">Tous les types</option><?php foreach ($TYPES as $t): ?><option <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
    <button class="btn btn-green" type="submit">Filtrer</button>
  </form>

  <div class="eq-grid">
    <?php foreach ($items as $it): $mine = (int) $it['owner_id'] === $uid; ?>
      <article class="eq-card">
        <div class="eq-card-top"><span class="eq-type"><?= e($it['type'] ?? '') ?></span><?= $eChip($it['status']) ?></div>
        <h3><?= e($it['name']) ?></h3>
        <p class="eq-owner">Proposé par <?= e($it['owner_name']) ?><?= $mine ? ' (vous)' : '' ?></p>
        <p class="eq-price"><?= $dt($it['daily_rate_dt']) ?> <small>/ jour</small></p>
        <?php if ($mine): ?>
          <a class="btn-link" href="<?= e(url('equipment&tab=mine&edit=' . (int) $it['id'])) ?>">Modifier</a>
        <?php elseif ($it['status'] !== 'Maintenance'): ?>
          <a class="btn btn-green" href="<?= e(url('equipment&book=' . (int) $it['id'])) ?>#book">Réserver</a>
        <?php else: ?>
          <span class="eq-muted">Indisponible (maintenance)</span>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (!$items): ?><p class="eq-muted">Aucun équipement ne correspond à votre recherche.</p><?php endif; ?>
  </div>

<?php /* ============================== MES ÉQUIPEMENTS ============================== */ elseif ($tab === 'mine'): ?>

  <div class="eq-panel">
    <h2><?= $edit ? 'Modifier « ' . e($edit['name']) . ' »' : 'Proposer un équipement' ?></h2>
    <form class="form" method="post" action="<?= e(url('equipment')) ?>" data-eq-validate novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="<?= $edit ? 'eq-update' : 'eq-create' ?>">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
      <div class="row2">
        <label>Nom<input name="name" value="<?= e((string) $f('name', $edit)) ?>" required data-label="Le nom" data-min="2" data-max="80" data-type="name" class="<?= $cls('name') ?>"><?= $err('name') ?></label>
        <label>Type<select name="type" required data-label="Le type" class="<?= $cls('type') ?>">
          <option value="">— Choisir —</option>
          <?php foreach ($TYPES as $t): ?><option <?= $f('type', $edit) === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select><?= $err('type') ?></label>
      </div>
      <div class="row2">
        <label>Prix par jour (DT)<input name="daily_rate_dt" inputmode="decimal" value="<?= e((string) $f('daily_rate_dt', $edit)) ?>" required data-label="Le prix" data-type="money" data-num-max="<?= $MAXRATE ?>" class="<?= $cls('daily_rate_dt') ?>"><?= $err('daily_rate_dt') ?></label>
        <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('status') ?>">
          <?php foreach ($ESTATUS as $s): ?><option <?= ($f('status', $edit) ?: 'Disponible') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select><?= $err('status') ?></label>
      </div>
      <button class="btn btn-green" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button>
      <?php if ($edit): ?><a class="btn-link" href="<?= e(url('equipment&tab=mine')) ?>">Annuler</a><?php endif; ?>
    </form>
  </div>

  <h3 class="tbl-title">Mes équipements (<?= count($items) ?>)</h3>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Nom</th><th>Type</th><th>Prix / jour</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['name']) ?></td><td><?= e($it['type'] ?? '') ?></td><td><?= $dt($it['daily_rate_dt']) ?></td><td><?= $eChip($it['status']) ?></td>
        <td class="r"><a class="act" href="<?= e(url('equipment&tab=mine&edit=' . (int) $it['id'])) ?>">Modifier</a>
          <?= $btn('eq-delete', (int) $it['id'], 'Supprimer', 'del', 'Supprimer « ' . $it['name'] . ' » ?') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="5">Vous ne proposez encore aucun équipement.</td></tr><?php endif; ?>
    </tbody></table></div>

<?php /* ============================== MES RÉSERVATIONS ============================== */ elseif ($tab === 'bookings'): ?>

  <?php if ($editBk && $bookEq): ?>
  <div class="eq-panel">
    <h2>Modifier ma demande pour « <?= e($bookEq['name']) ?> »</h2>
    <form class="form" method="post" action="<?= e(url('equipment')) ?>" data-eq-validate data-booking data-rate="<?= e((string) $bookEq['daily_rate_dt']) ?>" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="bk-update"><input type="hidden" name="id" value="<?= (int) $editBk['id'] ?>">
      <div class="row2">
        <label>Du<input type="date" name="start_date" min="<?= e($today) ?>" value="<?= e((string) $f('start_date', $editBk)) ?>" required data-label="La date de début" data-type="date" data-not-past="<?= e($today) ?>" class="<?= $cls('start_date') ?>"><?= $err('start_date') ?></label>
        <label>Au<input type="date" name="end_date" min="<?= e($today) ?>" value="<?= e((string) $f('end_date', $editBk)) ?>" required data-label="La date de fin" data-type="date" data-after="start_date" data-max-days="<?= $MAXDAYS ?>" class="<?= $cls('end_date') ?>"><?= $err('end_date') ?></label>
      </div>
      <?= $err('equipment_id') ?>
      <p class="eq-total" data-total></p>
      <button class="btn btn-green" type="submit">Enregistrer</button>
      <a class="btn-link" href="<?= e(url('equipment&tab=bookings')) ?>">Annuler</a>
    </form>
  </div>
  <?php endif; ?>

  <h3 class="tbl-title">Mes réservations (<?= count($bookings) ?>)</h3>
  <div class="tbl-wrap alt"><table class="tbl">
    <thead><tr><th>Équipement</th><th>Propriétaire</th><th>Du</th><th>Au</th><th>Total</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): $id = (int) $b['id']; ?>
      <tr>
        <td><?= e($b['equipment_name']) ?></td><td><?= e($b['owner_name']) ?></td>
        <td><?= e($b['start_date']) ?></td><td><?= e($b['end_date']) ?></td>
        <td><?= $dt($b['total']) ?> <small>(<?= (int) $b['days'] ?> j)</small></td><td><?= $bChip($b['status']) ?></td>
        <td class="r">
          <?php if ($b['status'] === 'En attente'): ?><a class="act" href="<?= e(url('equipment&tab=bookings&edit=' . $id)) ?>">Modifier</a><?php endif; ?>
          <?php if ($b['status'] === 'En attente' || ($b['status'] === 'Confirmée' && $b['start_date'] > $today)): ?>
            <?= $btn('bk-cancel', $id, 'Annuler', 'del', 'Annuler cette réservation ?') ?>
          <?php endif; ?>
          <?php if ($b['status'] !== 'Confirmée'): ?><?= $btn('bk-delete', $id, 'Supprimer', 'del', 'Supprimer cette réservation de votre historique ?') ?><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$bookings): ?><tr><td colspan="7">Aucune réservation. <a href="<?= e(url('equipment')) ?>">Parcourir le catalogue</a></td></tr><?php endif; ?>
    </tbody></table></div>

<?php /* ============================== DEMANDES REÇUES ============================== */ else: ?>

  <p class="note">Demandes reçues sur votre matériel. Confirmer une demande refuse automatiquement les autres demandes en attente sur les mêmes dates.</p>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Équipement</th><th>Locataire</th><th>Du</th><th>Au</th><th>Total</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): $id = (int) $b['id']; ?>
      <tr>
        <td><?= e($b['equipment_name']) ?></td><td><?= e($b['renter_name']) ?></td>
        <td><?= e($b['start_date']) ?></td><td><?= e($b['end_date']) ?></td>
        <td><?= $dt($b['total']) ?> <small>(<?= (int) $b['days'] ?> j)</small></td><td><?= $bChip($b['status']) ?></td>
        <td class="r">
          <?php if ($b['status'] === 'En attente'): ?>
            <?php if ($b['start_date'] >= $today): ?><?= $btn('bk-confirm', $id, 'Confirmer') ?><?php endif; ?>
            <?= $btn('bk-refuse', $id, 'Refuser', 'del', 'Refuser cette demande ?') ?>
          <?php elseif ($b['status'] === 'Confirmée' && $b['start_date'] <= $today): ?>
            <?= $btn('bk-finish', $id, 'Marquer terminée') ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$bookings): ?><tr><td colspan="7">Aucune demande pour le moment.</td></tr><?php endif; ?>
    </tbody></table></div>

<?php endif; ?>
</section>
<script src="<?= asset('js/equipment.js') ?>" defer></script>
