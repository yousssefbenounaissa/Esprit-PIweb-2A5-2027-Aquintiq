<?php
// Partage d'équipements – Demandes reçues pour mon matériel : confirmer / refuser / terminer.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/equipment-cards.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
try {
    $rows = (new BookingController())->getBookingsWithDetails(['owner_id' => (int) $me['id']]);
} catch (PDOException $e) {
    $rows = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$today = BookingController::today();
$btn = fn(int $id, string $do, string $label, string $cls = '') => '<form class="inline-form" method="post" action="' . e(url('booking-decision')) . '">' . csrfField() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="do" value="' . $do . '"><button class="act ' . $cls . ' link-btn" type="submit">' . $label . '</button></form>';
$title = 'Demandes reçues | AQUINTIQ'; $currentPage = 'equipment'; $eqTab = 'requests';
require __DIR__ . '/includes/top.php';
require __DIR__ . '/includes/equipment-tabs.php';
?>
  <h3 class="tbl-title">Demandes reçues (<?= count($rows) ?>)</h3>
  <div class="eq-grid">
    <?php foreach ($rows as $b): $id = (int) $b['id']; $act = '';
      if ($b['status'] === 'En attente') $act = $btn($id, 'confirm', 'Confirmer') . $btn($id, 'refuse', 'Refuser', 'del');
      elseif ($b['status'] === 'Confirmée' && $b['start_date'] <= $today) $act = $btn($id, 'finish', 'Marquer terminée');
      echo eqBookingCard($b, 'Locataire : ' . e($b['renter_name']), $act); endforeach; ?>
    <?php if (!$rows): ?><p class="eq-empty">Aucune demande pour le moment.</p><?php endif; ?>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
