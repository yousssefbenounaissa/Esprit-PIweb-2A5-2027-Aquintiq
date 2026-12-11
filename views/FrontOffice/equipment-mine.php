<?php
// Partage d'équipements – Mes équipements : liste de ses propres équipements (ajouter / modifier / supprimer).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/equipment-cards.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';

$me = requireAuth();
try {
    $items = (new EquipmentController())->getAllEquipments('', '', (int) $me['id']);
} catch (PDOException $e) {
    $items = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$title = 'Mes équipements | AQUINTIQ'; $currentPage = 'equipment'; $eqTab = 'mine';
require __DIR__ . '/includes/top.php';
require __DIR__ . '/includes/equipment-tabs.php';
?>
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem">
    <h3 class="tbl-title">Mes équipements (<?= count($items) ?>)</h3>
    <a class="btn btn-lime" href="<?= e(url('equipment-form')) ?>">+ Proposer un équipement</a>
  </div>
  <div class="eq-grid">
    <?php foreach ($items as $it):
      $act = '<a class="act" href="' . e(url('equipment-form', ['id' => (int) $it['id']])) . '">Modifier</a>'
           . '<form class="inline-form" method="post" action="' . e(url('equipment-delete')) . '" data-confirm="Supprimer « ' . e($it['name']) . ' » ?">' . csrfField() . '<input type="hidden" name="id" value="' . (int) $it['id'] . '"><button class="act del link-btn" type="submit">Supprimer</button></form>';
      echo eqEquipmentCard($it, $act); endforeach; ?>
    <?php if (!$items): ?><p class="eq-empty">Vous ne proposez encore aucun équipement.</p><?php endif; ?>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
