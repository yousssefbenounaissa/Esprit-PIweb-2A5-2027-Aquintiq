<?php
// Partage d'équipements – Catalogue (public) : recherche, filtre par type, bouton « Louer ».
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/EquipmentController.php';

$me = $_SESSION['user'] ?? null; $uid = $me ? (int) $me['id'] : 0;
$q    = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 60) : '';
$type = is_string($_GET['type'] ?? null) && in_array($_GET['type'], Equipment::TYPES, true) ? $_GET['type'] : '';
try {
    $items = (new EquipmentController())->getAllEquipments($q, $type);
} catch (PDOException $e) {
    $items = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$eChip = fn(string $s) => '<span class="chip st-' . ['Disponible' => 'disponible', 'Loué' => 'loue', 'Maintenance' => 'maintenance'][$s] . '">' . e($s) . '</span>';
$title = 'Partage d’équipements | AQUINTIQ'; $currentPage = 'equipment'; $eqTab = 'catalogue';
require __DIR__ . '/includes/top.php';
require __DIR__ . '/includes/equipment-tabs.php';
?>
  <form class="eq-filter" method="get" action="<?= e(url('equipment')) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher : tracteur, pompe, propriétaire…" aria-label="Rechercher">
    <select name="type" aria-label="Type"><option value="">Tous les types</option><?php foreach (Equipment::TYPES as $t): ?><option <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
    <button class="btn btn-green" type="submit">Filtrer</button>
  </form>

  <div class="eq-grid">
    <?php foreach ($items as $it): $mine = (int) $it['owner_id'] === $uid; ?>
      <article class="eq-card" data-status="<?= e($it['status']) ?>" data-total-booking="<?= (int) $it['total_booking'] ?>">
        <?= equipmentPhoto($it) ?>
        <div class="eq-card-top"><span class="eq-type"><?= e((string) $it['type']) ?></span><?= $eChip($it['status']) ?></div>
        <h3><?= e($it['name']) ?></h3>
        <p class="eq-owner">Proposé par <?= e($it['owner_name']) ?><?= $mine ? ' (vous)' : '' ?></p>
        <p class="eq-price"><?= e(dt($it['daily_rate_dt'])) ?> <small>/ jour</small></p>
        <p class="eq-total-booking"><?= (int) $it['total_booking'] ?> réservation(s)</p>
        <?php if ($mine): ?>
          <a class="btn-link" href="<?= e(url('equipment-form', ['id' => (int) $it['id']])) ?>">Modifier</a>
        <?php elseif ($it['status'] === 'Disponible'): ?>
          <a class="btn btn-green btn-louer" href="<?= e(url('booking-form', ['equipment' => (int) $it['id']])) ?>">Louer</a>
        <?php else: ?>
          <span class="eq-muted"><?= $it['status'] === 'Maintenance' ? 'Indisponible (maintenance)' : 'Déjà loué' ?></span>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (!$items): ?><p class="eq-muted">Aucun équipement ne correspond à votre recherche.</p><?php endif; ?>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/equipment.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
