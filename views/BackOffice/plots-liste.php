<?php
// Liste des parcelles (Back Office), filtrable par ferme (?farm=ID).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';
require_once __DIR__ . '/../../controllers/PlotController.php';

requireRole('Administrateur');
$farmId = isset($_GET['farm']) && (int) $_GET['farm'] > 0 ? (int) $_GET['farm'] : null;
try {
    $farms = (new FarmController())->getAllFarms();
    $plots = (new PlotController())->getPlotsWithDetails($farmId);
} catch (PDOException $e) {
    $farms = $plots = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$fmt = 'fmtNum';
$title = 'Admin – Parcelles | AQUINTIQ'; $currentPage = 'admin-farms';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('farm', 28) ?></span><div><h1>Parcelles</h1><p>Chaque parcelle appartient à une ferme ; la somme des parcelles ne dépasse pas la superficie de la ferme.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<section class="card tcard">
  <div class="tcard-head"><h2>Liste des parcelles (<?= count($plots) ?>)</h2>
    <span><a class="btn-sec" href="<?= e(url('admin-farms')) ?>">Fermes</a> <a class="btn-add" href="<?= e(url('admin-plot-form', $farmId ? ['farm' => $farmId] : [])) ?>">+ Ajouter une parcelle</a></span></div>
  <form class="bform" method="get" action="<?= e(url('admin-plots')) ?>">
    <label>Filtrer par ferme<select name="farm" onchange="this.form.submit()">
      <option value="">Toutes les fermes</option>
      <?php foreach ($farms as $f): ?><option value="<?= (int) $f['id'] ?>" <?= $farmId === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['name']) ?></option><?php endforeach; ?>
    </select></label>
    <noscript><div class="full"><button class="btn-sec" type="submit">Filtrer</button></div></noscript>
  </form>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Parcelle</th><th>Ferme</th><th>Culture</th><th>Surface</th><th>Sol</th><th>Irrigation</th><th>pH</th><th>Humidité du sol</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($plots as $p): ?>
      <tr>
        <td><?= (int) $p['id'] ?></td>
        <td><?= e($p['label']) ?></td>
        <td><?= e($p['farm_name']) ?></td>
        <td><?= $p['crop_name'] ? e($p['crop_name']) : '<small>Aucune</small>' ?></td>
        <td><?= e($fmt($p['area_ha'])) ?> ha</td>
        <td><?= $p['soil_type'] ? e($p['soil_type']) : '<small>—</small>' ?></td>
        <td><?= $p['irrigation_type'] ? e($p['irrigation_type']) : '<small>—</small>' ?></td>
        <td><?= $p['ph'] !== null ? e((string) $p['ph']) : '<small>—</small>' ?></td>
        <td><?php if ($p['soil_moisture'] === null || $p['soil_moisture'] === ''): ?><small>—</small><?php else: $m = (int) $p['soil_moisture']; ?>
          <span class="chip <?= $m < 30 ? 'off' : 'ok' ?>"><?= $m ?> %</span><?= $m < 30 ? ' <small>Sol sec</small>' : '' ?><?php endif; ?></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-plot-form', ['id' => (int) $p['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-plot-delete')) ?>" data-confirm="Supprimer la parcelle « <?= e($p['label']) ?> » ?"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$plots): ?><tr><td colspan="10">Aucune parcelle.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script>';   // confirmation avant suppression (data-confirm)
require __DIR__ . '/partials/bottom.php';
