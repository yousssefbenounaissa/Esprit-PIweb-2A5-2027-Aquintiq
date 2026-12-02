<?php
/** Back Office – Partage d'équipements.
 *  Variables : $users, $items, $allItems, $bookings, $edit, $editBk, $stats, $q, $type, $status, $bstatus, $flash, $old, $errors, $form */
$TYPES   = \App\Models\Equipment::TYPES;
$ESTATUS = \App\Models\Equipment::STATUSES;
$BSTATUS = \App\Models\Booking::STATUSES;
$MAXDAYS = \App\Models\Booking::MAX_DAYS;
$MAXRATE = \App\Models\Equipment::MAX_RATE;

// Valeur d'un champ : saisie précédente (si erreur sur CE formulaire) sinon ligne en cours de modification
$fe  = fn(string $k) => $form === 'eq' && array_key_exists($k, $old) ? $old[$k] : ($edit[$k] ?? '');
$fb  = fn(string $k) => $form === 'bk' && array_key_exists($k, $old) ? $old[$k] : ($editBk[$k] ?? '');
$err = fn(string $f, string $k) => $form === $f && isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn(string $f, string $k) => $form === $f && isset($errors[$k]) ? 'invalid' : '';
$dt  = fn($v) => number_format((float) $v, 3, ',', ' ') . ' DT';
$bChip = fn(string $s) => '<span class="chip ' . ['Confirmée' => 'ok', 'En attente' => 'info', 'Terminée' => 'off', 'Annulée' => 'off'][$s] . '">' . e($s) . '</span>';
$eChip = fn(string $s) => '<span class="chip ' . ['Disponible' => 'ok', 'Loué' => 'info', 'Maintenance' => 'off'][$s] . '">' . e($s) . '</span>';
?>
<link rel="stylesheet" href="<?= asset('css/equipment.css') ?>">
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('tool', 28) ?></span><div><h1>Partage d’équipements</h1><p>Gérer le matériel partagé entre agriculteurs et toutes les réservations.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<?php if ($stats): ?>
<div class="eq-stats">
  <div class="card"><span>Équipements</span><strong><?= $stats['total'] ?></strong></div>
  <div class="card"><span>Disponibles</span><strong><?= $stats['dispo'] ?></strong></div>
  <div class="card"><span>En maintenance</span><strong><?= $stats['maint'] ?></strong></div>
  <div class="card"><span>Demandes en attente</span><strong><?= $stats['pending'] ?></strong></div>
  <div class="card"><span>Chiffre d’affaires (confirmé + terminé)</span><strong><?= $dt($stats['revenue']) ?></strong></div>
</div>
<?php endif; ?>

<!-- ======================= ÉQUIPEMENT : formulaire ======================= -->
<section class="card tcard">
  <div class="tcard-head"><h2><?= $edit ? 'Modifier l’équipement #' . (int) $edit['id'] : 'Ajouter un équipement' ?></h2>
    <?php if ($edit): ?><a class="btn-sec" href="<?= e(url('admin-equipment')) ?>">Annuler</a><?php endif; ?></div>
  <form class="bform" method="post" action="<?= e(url('admin-equipment')) ?>" data-eq-validate novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="<?= $edit ? 'eq-update' : 'eq-create' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
    <label>Nom<input name="name" value="<?= e((string) $fe('name')) ?>" required data-label="Le nom" data-min="2" data-max="80" data-type="name" class="<?= $cls('eq', 'name') ?>"><?= $err('eq', 'name') ?></label>
    <label>Type<select name="type" required data-label="Le type" class="<?= $cls('eq', 'type') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($TYPES as $t): ?><option <?= $fe('type') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select><?= $err('eq', 'type') ?></label>
    <label>Prix par jour (DT)<input name="daily_rate_dt" inputmode="decimal" value="<?= e((string) $fe('daily_rate_dt')) ?>" required data-label="Le prix" data-type="money" data-num-max="<?= $MAXRATE ?>" class="<?= $cls('eq', 'daily_rate_dt') ?>"><?= $err('eq', 'daily_rate_dt') ?></label>
    <label>Propriétaire<select name="owner_id" required data-label="Le propriétaire" class="<?= $cls('eq', 'owner_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $fe('owner_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
    </select><?= $err('eq', 'owner_id') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('eq', 'status') ?>">
      <?php foreach ($ESTATUS as $s): ?><option <?= ($fe('status') ?: 'Disponible') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $err('eq', 'status') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $edit ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>

<!-- ======================= ÉQUIPEMENT : liste ======================= -->
<section class="card tcard alt">
  <div class="tcard-head"><h2>Équipements (<?= count($items) ?>)</h2>
    <form class="eq-filter" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
      <input type="hidden" name="page" value="admin-equipment">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, type, propriétaire…" aria-label="Rechercher">
      <select name="type" aria-label="Type"><option value="">Tous les types</option><?php foreach ($TYPES as $t): ?><option <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
      <select name="status" aria-label="Statut"><option value="">Tous les statuts</option><?php foreach ($ESTATUS as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
      <button class="btn-sec" type="submit">Filtrer</button>
    </form></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Nom</th><th>Type</th><th>Prix / jour</th><th>Propriétaire</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= (int) $it['id'] ?></td>
        <td><?= e($it['name']) ?></td>
        <td><?= e($it['type'] ?? '') ?></td>
        <td><?= $dt($it['daily_rate_dt']) ?></td>
        <td><?= e($it['owner_name']) ?></td>
        <td><?= $eChip($it['status']) ?></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-equipment&edit=' . (int) $it['id'])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-equipment')) ?>" data-confirm="Supprimer « <?= e($it['name']) ?> » ?"><?= csrfField() ?>
            <input type="hidden" name="action" value="eq-delete"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="7">Aucun équipement.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<!-- ======================= RÉSERVATION : formulaire ======================= -->
<section class="card tcard" id="bookings">
  <div class="tcard-head"><h2><?= $editBk ? 'Modifier la réservation #' . (int) $editBk['id'] : 'Ajouter une réservation' ?></h2>
    <?php if ($editBk): ?><a class="btn-sec" href="<?= e(url('admin-equipment')) ?>#bookings">Annuler</a><?php endif; ?></div>
  <form class="bform" method="post" action="<?= e(url('admin-equipment')) ?>" data-eq-validate data-booking novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="<?= $editBk ? 'bk-update' : 'bk-create' ?>">
    <?php if ($editBk): ?><input type="hidden" name="id" value="<?= (int) $editBk['id'] ?>"><?php endif; ?>
    <label>Équipement<select name="equipment_id" required data-label="L’équipement" data-rate-source class="<?= $cls('bk', 'equipment_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($allItems as $it): ?><option value="<?= (int) $it['id'] ?>" data-rate="<?= e((string) $it['daily_rate_dt']) ?>" data-owner="<?= (int) $it['owner_id'] ?>" <?= (int) $fb('equipment_id') === (int) $it['id'] ? 'selected' : '' ?>><?= e($it['name'] . ' – ' . $it['owner_name']) ?><?= $it['status'] === 'Maintenance' ? ' (maintenance)' : '' ?></option><?php endforeach; ?>
    </select><?= $err('bk', 'equipment_id') ?></label>
    <label>Locataire<select name="renter_id" required data-label="Le locataire" data-not-owner class="<?= $cls('bk', 'renter_id') ?>">
      <option value="">— Choisir —</option>
      <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $fb('renter_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
    </select><?= $err('bk', 'renter_id') ?></label>
    <label>Du<input type="date" name="start_date" value="<?= e((string) $fb('start_date')) ?>" required data-label="La date de début" data-type="date" class="<?= $cls('bk', 'start_date') ?>"><?= $err('bk', 'start_date') ?></label>
    <label>Au<input type="date" name="end_date" value="<?= e((string) $fb('end_date')) ?>" required data-label="La date de fin" data-type="date" data-after="start_date" data-max-days="<?= $MAXDAYS ?>" class="<?= $cls('bk', 'end_date') ?>"><?= $err('bk', 'end_date') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cls('bk', 'status') ?>">
      <?php foreach ($BSTATUS as $s): ?><option <?= ($fb('status') ?: 'En attente') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $err('bk', 'status') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $editBk ? 'Enregistrer' : '+ Ajouter' ?></button><span class="eq-total" data-total></span></div>
  </form>
</section>

<!-- ======================= RÉSERVATION : liste ======================= -->
<section class="card tcard alt">
  <div class="tcard-head"><h2>Réservations (<?= count($bookings) ?>)</h2>
    <form class="eq-filter" method="get" action="<?= e(BASE_URL . '/index.php') ?>#bookings">
      <input type="hidden" name="page" value="admin-equipment">
      <select name="bstatus" aria-label="Statut de réservation"><option value="">Tous les statuts</option><?php foreach ($BSTATUS as $s): ?><option <?= $bstatus === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
      <button class="btn-sec" type="submit">Filtrer</button>
    </form></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Équipement</th><th>Propriétaire</th><th>Locataire</th><th>Du</th><th>Au</th><th>Jours</th><th>Total</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
      <tr>
        <td><?= (int) $b['id'] ?></td>
        <td><?= e($b['equipment_name']) ?></td>
        <td><?= e($b['owner_name']) ?></td>
        <td><?= e($b['renter_name']) ?></td>
        <td><?= e($b['start_date']) ?></td>
        <td><?= e($b['end_date']) ?></td>
        <td><?= (int) $b['days'] ?></td>
        <td><?= $dt($b['total']) ?></td>
        <td><?= $bChip($b['status']) ?></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-equipment&editbk=' . (int) $b['id'])) ?>#bookings">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-equipment')) ?>" data-confirm="Supprimer la réservation #<?= (int) $b['id'] ?> ?"><?= csrfField() ?>
            <input type="hidden" name="action" value="bk-delete"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$bookings): ?><tr><td colspan="10">Aucune réservation.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<script src="<?= asset('js/equipment.js') ?>"></script>
