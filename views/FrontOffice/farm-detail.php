<?php
// Une ferme : caractéristiques, techniciens et parcelles (cartes).
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FarmController.php';
require_once __DIR__ . '/../../controllers/PlotController.php';

$me = requireAuth();
$farmC = new FarmController();
$id = (int) ($_GET['id'] ?? 0);
try {
    $farm = $farmC->getFarmWithDetails($id);
    if (!$farm) notFound();
    if (!$farmC->canView($farm, $me)) forbidden();
    $plots = (new PlotController())->getPlotsWithDetails($id);
    $technicians = $farmC->getTechnicians($id);
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql.');
    redirect('farms');
}
$canManage = $farmC->canManage($farm, $me);
$free = max((float) $farm['area_ha'] - (float) $farm['plots_area'], 0);
$flash = takeFlash();
$fmt = 'fmtNum';
$title = $farm['name'] . ' | AQUINTIQ'; $currentPage = 'farms';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('farm', 40) ?></span><h1><?= e($farm['name']) ?></h1><p class="lead"><?= e($farm['region'] ?? 'Région non précisée') ?> · <?= e($fmt($farm['area_ha'])) ?> ha</p></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <p><a class="btn-sec" href="<?= e(url('farms')) ?>">← Mes fermes</a></p>
  <dl class="facts">
    <div><dt>Superficie</dt><dd><?= e($fmt($farm['area_ha'])) ?> ha</dd></div>
    <div><dt>Répartie en parcelles</dt><dd><?= e($fmt($farm['plots_area'])) ?> ha</dd></div>
    <div><dt>Encore libre</dt><dd><?= e($fmt($free)) ?> ha</dd></div>
    <div><dt>Source d’eau</dt><dd><?= $farm['water_source'] ? e($farm['water_source']) : '—' ?></dd></div>
    <div><dt>Propriétaire</dt><dd><?= e($farm['owner_name']) ?></dd></div>
    <div><dt>Techniciens</dt><dd><?= count($technicians) ?></dd></div>
  </dl>
  <?php if ($farm['latitude'] !== null && $farm['longitude'] !== null && $farm['latitude'] !== ''): ?>
  <h3 class="tbl-title">Localisation</h3>
  <div id="farm-map" class="farm-map readonly" data-readonly data-lat="<?= e((string) $farm['latitude']) ?>" data-lng="<?= e((string) $farm['longitude']) ?>"></div>
  <p class="map-hint"><?= e(number_format((float) $farm['latitude'], 5, '.', '')) ?>, <?= e(number_format((float) $farm['longitude'], 5, '.', '')) ?> · <a href="https://www.openstreetmap.org/?mlat=<?= e((string) $farm['latitude']) ?>&amp;mlon=<?= e((string) $farm['longitude']) ?>#map=14/<?= e((string) $farm['latitude']) ?>/<?= e((string) $farm['longitude']) ?>" target="_blank" rel="noopener">Ouvrir dans OpenStreetMap</a></p>
  <?php endif; ?>
  <?php if ($farm['description']): ?><p class="note"><?= e($farm['description']) ?></p><?php endif; ?>
  <?php if ($canManage): ?>
  <div class="farm-actions">
    <a class="btn btn-green" href="<?= e(url('plot-form', ['farm' => (int) $farm['id']])) ?>">+ Ajouter une parcelle</a>
    <a class="btn-mini" href="<?= e(url('farm-form', ['id' => (int) $farm['id']])) ?>">Modifier la ferme</a>
    <form class="inline-form" method="post" action="<?= e(url('farm-delete')) ?>" data-confirm="Supprimer la ferme « <?= e($farm['name']) ?> » ?"><?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int) $farm['id'] ?>"><button class="btn-mini danger" type="submit">Supprimer la ferme</button></form>
  </div>
  <?php endif; ?>
  <h3 class="tbl-title">Techniciens (<?= count($technicians) ?>)</h3>
  <div class="tech-box">
    <?php if ($technicians): ?><ul class="tech-list">
      <?php foreach ($technicians as $t): ?>
      <li><span><strong><?= e($t['name']) ?></strong> <small><?= e($t['email']) ?><?= $t['principal'] ? ' · affecté par l’administrateur' : '' ?></small></span>
        <?php if ($canManage && !$t['principal']): ?><form class="inline-form" method="post" action="<?= e(url('farm-tech-remove')) ?>" data-confirm="Retirer <?= e($t['name']) ?> de cette ferme ?"><?= csrfField() ?>
          <input type="hidden" name="farm_id" value="<?= (int) $farm['id'] ?>"><input type="hidden" name="user_id" value="<?= (int) $t['id'] ?>"><button class="btn-mini danger" type="submit">Retirer</button></form><?php endif; ?></li>
      <?php endforeach; ?></ul>
    <?php else: ?><p class="note">Aucun technicien pour le moment.</p><?php endif; ?>
    <?php if ($canManage): ?>
    <form class="form tech-form" method="post" action="<?= e(url('farm-tech-add')) ?>">
      <?= csrfField() ?><input type="hidden" name="farm_id" value="<?= (int) $farm['id'] ?>">
      <p class="note">Entrez l’e-mail du technicien et choisissez son mot de passe : il pourra se connecter avec. Si son compte existe déjà, il est simplement ajouté à la ferme.</p>
      <div class="row2">
        <label>E-mail du technicien<input type="email" name="email" required maxlength="120" autocomplete="off"></label>
        <label>Nom (facultatif)<input name="name" maxlength="80" autocomplete="off"></label>
      </div>
      <label>Mot de passe (8 caractères minimum)<input type="password" name="password" minlength="8" autocomplete="new-password"></label>
      <button class="btn btn-green" type="submit">+ Ajouter le technicien</button>
    </form>
    <?php endif; ?>
  </div>
  <h3 class="tbl-title">Parcelles (<?= count($plots) ?>)</h3>
  <div class="plot-grid">
  <?php foreach ($plots as $p):
      $mo = ($p['soil_moisture'] === null || $p['soil_moisture'] === '') ? null : (int) $p['soil_moisture'];
      $ph = $p['ph'] === null ? null : (float) $p['ph'];
      $phCls = $ph === null ? '' : ($ph < 6 ? 'acid' : ($ph > 7.5 ? 'base' : 'neutral'));
      $phTxt = $ph === null ? '' : ($ph < 6 ? 'acide' : ($ph > 7.5 ? 'basique' : 'neutre'));
      $share = (float) $farm['area_ha'] > 0 ? min(100, round((float) $p['area_ha'] / (float) $farm['area_ha'] * 100)) : 0; ?>
    <article class="plot-card">
      <header>
        <h4><?= e($p['label']) ?></h4>
        <span class="chip-crop"><?= $p['crop_name'] ? e($p['crop_name']) : 'Sans culture' ?></span>
      </header>
      <p class="plot-area"><strong><?= e($fmt($p['area_ha'])) ?> ha</strong> <small><?= (int) $share ?> % de la ferme</small></p>
      <div class="tags">
        <?php if ($p['soil_type']): ?><span class="tag">Sol <?= e(mb_strtolower($p['soil_type'])) ?></span><?php endif; ?>
        <?php if ($p['irrigation_type']): ?><span class="tag"><?= e($p['irrigation_type']) ?></span><?php endif; ?>
        <?php if ($p['planting_date']): ?><span class="tag">Planté le <?= e(date('d/m/Y', strtotime($p['planting_date']))) ?></span><?php endif; ?>
        <?php if (!$p['soil_type'] && !$p['irrigation_type'] && !$p['planting_date']): ?><span class="tag off">Caractéristiques non renseignées</span><?php endif; ?>
      </div>
      <div class="gauge"><div class="gauge-top"><span>Humidité du sol</span><b><?= $mo === null ? '—' : $mo . ' %' ?></b></div>
        <div class="bar <?= $mo === null ? '' : ($mo < 30 ? 'dry' : ($mo > 75 ? 'wet' : 'good')) ?>"><span style="width:<?= (int) ($mo ?? 0) ?>%"></span></div>
        <?php if ($mo !== null && $mo < 30): ?><small class="warn">Sol sec : à irriguer</small><?php endif; ?></div>
      <div class="gauge"><div class="gauge-top"><span>pH du sol</span><b><?= $ph === null ? '—' : e((string) $ph) . ' · ' . $phTxt ?></b></div>
        <div class="bar ph <?= $phCls ?>"><span style="width:<?= $ph === null ? 0 : (int) round($ph / 14 * 100) ?>%"></span></div></div>
      <?php if ($p['notes']): ?><p class="plot-notes"><?= e($p['notes']) ?></p><?php endif; ?>
      <?php if ($canManage): ?>
      <footer>
        <a class="btn-mini" href="<?= e(url('plot-form', ['id' => (int) $p['id']])) ?>">Modifier</a>
        <form class="inline-form" method="post" action="<?= e(url('plot-delete')) ?>" data-confirm="Supprimer la parcelle « <?= e($p['label']) ?> » ?"><?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn-mini danger" type="submit">Supprimer</button></form>
      </footer>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if (!$plots): ?><p class="note">Aucune parcelle pour le moment.<?= $canManage ? ' Cliquez sur « + Ajouter une parcelle ».' : '' ?></p><?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/users.js') . '"></script>'
    . '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">'
    . '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script src="' . asset('js/farm-map.js') . '"></script>';   // confirmation avant suppression (data-confirm)
require __DIR__ . '/includes/bottom.php';
