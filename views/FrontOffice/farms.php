<?php
// Mes fermes : agriculteur = les siennes, technicien = celles qui lui sont affectées, administrateur = toutes.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';

$me = requireAuth();
$role = $me['role'] ?? '';
$farmC = new FarmController();
try {
    $farms = match ($role) {
        'Agriculteur' => $farmC->getFarmsWithDetails((int) $me['id']),
        'Technicien'  => $farmC->getFarmsWithDetails(null, (int) $me['id']),
        default       => $farmC->getFarmsWithDetails(),
    };
} catch (PDOException $e) {
    $farms = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$canAdd = $role === 'Agriculteur';
$fmt = 'fmtNum';
$m = modules()['farms'];
$title = $m['label'] . ' | AQUINTIQ'; $currentPage = 'farms';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon($m['icon'], 40) ?></span><h1><?= e($m['label']) ?></h1><p class="lead"><?= e($m['desc']) ?></p></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <?php if ($role === 'Administrateur'): ?><p class="note">Vous voyez toutes les fermes. <a href="<?= e(url('admin-farms')) ?>">Les gérer dans le Back Office</a>.</p><?php endif; ?>
  <?php if ($canAdd): ?><p><a class="btn btn-green" href="<?= e(url('farm-form')) ?>">+ Ajouter une ferme</a></p><?php endif; ?>
  <div class="farm-grid">
  <?php foreach ($farms as $fm): $pct = (float) $fm['area_ha'] > 0 ? min(100, round((float) $fm['plots_area'] / (float) $fm['area_ha'] * 100)) : 0; ?>
    <article class="farm-card">
      <h3><a href="<?= e(url('farm', ['id' => (int) $fm['id']])) ?>"><?= e($fm['name']) ?></a></h3>
      <p class="farm-meta"><?= e($fm['region'] ?? 'Région non précisée') ?> · <?= e($fmt($fm['area_ha'])) ?> ha<?= $fm['water_source'] ? ' · ' . e($fm['water_source']) : '' ?></p>
      <?php if ($role !== 'Agriculteur'): ?><p class="farm-meta">Propriétaire : <?= e($fm['owner_name']) ?></p><?php endif; ?>
      <div class="meter" title="Surface répartie en parcelles"><span style="width:<?= (int) $pct ?>%"></span></div>
      <p class="farm-meta"><?= (int) $fm['plots_count'] ?> parcelle(s) · <?= e($fmt($fm['plots_area'])) ?> ha répartis (<?= (int) $pct ?> %)</p>
      <p><a class="btn btn-green" href="<?= e(url('farm', ['id' => (int) $fm['id']])) ?>">Ouvrir</a></p>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if (!$farms): ?>
    <p class="note"><?= $role === 'Technicien' ? 'Aucune ferme ne vous est affectée pour le moment.' : ($role === 'Agriculteur' ? 'Vous n’avez pas encore de ferme : cliquez sur « Ajouter une ferme » pour commencer.' : 'Aucune ferme enregistrée.') ?></p>
  <?php endif; ?>
</section>
<?php
require __DIR__ . '/includes/bottom.php';
