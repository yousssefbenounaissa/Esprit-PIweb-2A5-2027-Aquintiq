<?php
// Partage d'équipements – Mes réservations (en tant que locataire) : modifier / annuler / supprimer.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/equipment-cards.php';
require_once __DIR__ . '/../../controllers/BookingController.php';

$me = requireAuth();
try {
    $rows = (new BookingController())->getBookingsWithDetails(['renter_id' => (int) $me['id']]);
} catch (PDOException $e) {
    $rows = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$today = BookingController::today();
$title = 'Mes réservations | AQUINTIQ'; $currentPage = 'equipment'; $eqTab = 'bookings';
require __DIR__ . '/includes/top.php';
require __DIR__ . '/includes/equipment-tabs.php';
?>
  <h3 class="tbl-title">Mes réservations (<?= count($rows) ?>)</h3>
  <div class="eq-grid">
    <?php foreach ($rows as $b):
      $id = (int) $b['id']; $act = '';
      if ($b['status'] === 'En attente') $act .= '<a class="act" href="' . e(url('booking-form', ['id' => $id])) . '">Modifier</a>';
      $form = fn(string $do, string $conf, string $label) => '<form class="inline-form" method="post" action="' . e(url('booking-action')) . '" data-confirm="' . e($conf) . '">' . csrfField() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="do" value="' . $do . '"><button class="act del link-btn" type="submit">' . $label . '</button></form>';
      if ($b['status'] === 'En attente' || ($b['status'] === 'Confirmée' && $b['start_date'] > $today)) $act .= $form('cancel', 'Annuler cette réservation ?', 'Annuler');
      if (in_array($b['status'], ['Terminée', 'Annulée'], true)) $act .= $form('delete', 'Supprimer de votre historique ?', 'Supprimer');
      echo eqBookingCard($b, 'Propriétaire : ' . e($b['owner_name']), $act); endforeach; ?>
    <?php if (!$rows): ?><p class="eq-empty">Aucune réservation. Parcourez le <a href="<?= e(url('equipment')) ?>">catalogue</a>.</p><?php endif; ?>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
