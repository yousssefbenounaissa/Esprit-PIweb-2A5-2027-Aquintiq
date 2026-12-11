<?php
// Liste des fermes (Back Office) : comme activites-liste.php chez le prof. Modifier / Supprimer / voir les parcelles.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';

requireRole('Administrateur');
$farmC = new FarmController();
try {
    $farms = $farmC->getFarmsWithDetails();
} catch (PDOException $e) {
    $farms = [];
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
}
$flash = takeFlash();
$totalArea  = array_sum(array_column($farms, 'area_ha'));
$totalPlots = array_sum(array_column($farms, 'plots_count'));
$fmt = 'fmtNum';
$title = 'Admin – Fermes | AQUINTIQ'; $currentPage = 'admin-farms';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('farm', 28) ?></span><div><h1>Fermes</h1><p>Créer, modifier et supprimer les fermes, puis gérer leurs parcelles.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<p class="note">Résumé : <strong><?= count($farms) ?></strong> ferme(s), <strong><?= e($fmt($totalArea)) ?> ha</strong> au total, <strong><?= (int) $totalPlots ?></strong> parcelle(s).</p>

<section class="card tcard">
  <div class="tcard-head"><h2>Liste des fermes (<?= count($farms) ?>)</h2>
    <span><a class="btn-sec" href="<?= e(url('admin-plots')) ?>">Toutes les parcelles</a> <a class="btn-add" href="<?= e(url('admin-farm-form')) ?>">+ Ajouter une ferme</a></span></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Nom</th><th>Région</th><th>Superficie</th><th>Propriétaire</th><th>Technicien</th><th>Parcelles</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($farms as $f): ?>
      <tr>
        <td><?= (int) $f['id'] ?></td>
        <td><?= e($f['name']) ?></td>
        <td><?= e($f['region'] ?? '') ?></td>
        <td><?= e($fmt($f['area_ha'])) ?> ha</td>
        <td><?= e($f['owner_name']) ?></td>
        <td><?= $f['technician_name'] ? e($f['technician_name']) : '<small>Non affecté</small>' ?></td>
        <td style="white-space:nowrap"><a class="act" href="<?= e(url('admin-plots', ['farm' => (int) $f['id']])) ?>"><?= (int) $f['plots_count'] ?> (<?= e($fmt($f['plots_area'])) ?> ha)</a></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-farm-form', ['id' => (int) $f['id']])) ?>">Modifier</a>
          <form class="inline-form" method="post" action="<?= e(url('admin-farm-delete')) ?>" data-confirm="Supprimer la ferme « <?= e($f['name']) ?> » ?"><?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$farms): ?><tr><td colspan="8">Aucune ferme enregistrée.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script>';   // confirmation avant suppression (data-confirm)
require __DIR__ . '/partials/bottom.php';
