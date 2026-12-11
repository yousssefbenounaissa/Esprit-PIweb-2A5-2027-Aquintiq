<?php
// Partage d'équipements (Back Office) : statistiques, équipements et réservations (filtres, modifier, supprimer).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/equipment-cards.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

requireRole('Administrateur');
$q      = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 60) : '';
$type   = is_string($_GET['type'] ?? null) && in_array($_GET['type'], Equipment::TYPES, true) ? $_GET['type'] : '';
$status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], Equipment::STATUSES, true) ? $_GET['status'] : '';
$bstatus = is_string($_GET['bstatus'] ?? null) && in_array($_GET['bstatus'], Booking::STATUSES, true) ? $_GET['bstatus'] : '';
try {
    $eqC = new EquipmentController(); $bkC = new BookingController();
    $items = $eqC->getAllEquipments($q, $type, null, $status);
    $bookings = $bkC->getBookingsWithDetails(['status' => $bstatus]);
    $stats = $eqC->stats() + $bkC->stats();
} catch (PDOException $e) {
    $items = $bookings = []; $stats = null;
    flash('err', 'Base de données indisponible ou erreur SQL : vérifiez config.php et database/schema.sql.');
}
$flash = takeFlash();
$dtf  = fn($v) => number_format((float) $v, 3, ',', ' ') . ' DT';
$title = 'Admin – Partage d’équipements | AQUINTIQ'; $currentPage = 'admin-equipment';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-title mod-title"><span class="mod-ic"><?= icon('tool', 28) ?></span><div><h1>Partage d’équipements</h1><p>Gérer le matériel partagé entre agriculteurs et toutes les réservations.</p></div></div>

<?php if ($stats): ?>
<div class="eq-stats">
  <div class="card"><span>Équipements</span><strong><?= $stats['total'] ?></strong></div>
  <div class="card"><span>Disponibles</span><strong><?= $stats['dispo'] ?></strong></div>
  <div class="card"><span>En maintenance</span><strong><?= $stats['maint'] ?></strong></div>
  <div class="card"><span>Demandes en attente</span><strong><?= $stats['pending'] ?></strong></div>
  <div class="card"><span>Chiffre d’affaires (confirmé + terminé)</span><strong><?= $dtf($stats['revenue']) ?></strong></div>
</div>
<?php endif; ?>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Équipements (<?= count($items) ?>)</h2>
    <form class="eq-filter" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
      <input type="hidden" name="page" value="admin-equipment">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, type, propriétaire…" aria-label="Rechercher">
      <select name="type" aria-label="Type"><option value="">Tous les types</option><?php foreach (Equipment::TYPES as $t): ?><option <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
      <select name="status" aria-label="Statut"><option value="">Tous les statuts</option><?php foreach (Equipment::STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
      <button class="btn-sec" type="submit">Filtrer</button>
      <a class="btn-add" href="<?= e(url('admin-equipment-form')) ?>">+ Ajouter</a>
    </form></div>
  <div class="eq-grid">
    <?php foreach ($items as $it):
      $act = '<a class="act" href="' . e(url('admin-equipment-form', ['id' => (int) $it['id']])) . '">Modifier</a>'
           . '<form class="inline-form" method="post" action="' . e(url('admin-equipment-delete')) . '" data-confirm="Supprimer « ' . e($it['name']) . ' » ?">' . csrfField() . '<input type="hidden" name="id" value="' . (int) $it['id'] . '"><button class="act del link-btn" type="submit">Supprimer</button></form>';
      echo eqEquipmentCard($it, $act, true); endforeach; ?>
    <?php if (!$items): ?><p class="eq-empty">Aucun équipement.</p><?php endif; ?>
  </div>
</section>

<section class="card tcard alt" id="bookings">
  <div class="tcard-head"><h2>Réservations (<?= count($bookings) ?>)</h2>
    <form class="eq-filter" method="get" action="<?= e(BASE_URL . '/index.php') ?>#bookings">
      <input type="hidden" name="page" value="admin-equipment">
      <select name="bstatus" aria-label="Statut de réservation"><option value="">Tous les statuts</option><?php foreach (Booking::STATUSES as $s): ?><option <?= $bstatus === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
      <button class="btn-sec" type="submit">Filtrer</button>
      <a class="btn-add" href="<?= e(url('admin-booking-form')) ?>">+ Ajouter</a>
    </form></div>
  <div class="eq-grid">
    <?php foreach ($bookings as $b):
      $act = '<a class="act" href="' . e(url('admin-booking-form', ['id' => (int) $b['id']])) . '">Modifier</a>'
           . '<form class="inline-form" method="post" action="' . e(url('admin-booking-delete')) . '" data-confirm="Supprimer la réservation #' . (int) $b['id'] . ' ?">' . csrfField() . '<input type="hidden" name="id" value="' . (int) $b['id'] . '"><button class="act del link-btn" type="submit">Supprimer</button></form>';
      echo eqBookingCard($b, 'Propriétaire : ' . e($b['owner_name']) . ' · Locataire : ' . e($b['renter_name']), $act); endforeach; ?>
    <?php if (!$bookings): ?><p class="eq-empty">Aucune réservation.</p><?php endif; ?>
  </div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
