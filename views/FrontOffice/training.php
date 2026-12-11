<?php
// Formations – catalogue : recherche (mot-clé, niveau, durée, places), mes formations, recherches enregistrées.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';
require_once __DIR__ . '/../../controllers/TrainingSearchController.php';

$me = $_SESSION['user'] ?? null; $uid = $me ? (int) $me['id'] : 0;
$search = new TrainingSearch($uid);
require_once __DIR__ . '/../../includes/demo-seed.php'; demoSeedFormations();
$search->applyQuery($_GET);
$formations = $mine = $saved = []; $enr = [];
try {
    $formations = (new FormationController())->searchFormations($search, true);
    if ($uid) {
        $enr = (new EnrollmentController())->getByUser($uid);
        $saved = (new TrainingSearchController())->getByUser($uid);
    }
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible : vérifiez config.php et l’import de database/schema.sql (database/update-formations.sql).');
}
$mine = array_filter($enr, fn($x) => $x['status'] !== 'Annulé');
$flash = takeFlash();
$title = 'Formations | AQUINTIQ'; $currentPage = 'training';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('book', 40) ?></span><h1>Formations</h1>
  <p class="lead">Des cours courts pour les jeunes agriculteurs : cultures, calendrier, irrigation.</p></div></header>
<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

  <form class="tr-tools" method="get" action="<?= e(url('training')) ?>" id="tr-search">
    <input type="search" name="q" value="<?= e($search->getKeyword()) ?>" maxlength="80" placeholder="Rechercher : irrigation, sol, calendrier…" aria-label="Mot-clé">
    <select name="level" aria-label="Niveau"><option value="">Tous les niveaux</option><?php foreach (Formation::LEVELS as $l): ?><option <?= $search->getLevel() === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input type="number" name="max_h" min="1" max="200" value="<?= e((string) ($search->getMaxDurationH() ?? '')) ?>" placeholder="Durée max (h)" aria-label="Durée maximale en heures">
    <label class="tr-check"><input type="checkbox" name="open" value="1" <?= $search->getOnlyOpen() ? 'checked' : '' ?>> Places disponibles</label>
    <button class="btn btn-green" type="submit">Rechercher</button>
    <?php if ($search->hasCriteria()): ?><a class="btn-link" href="<?= e(url('training')) ?>">Réinitialiser</a><?php endif; ?>
    <span class="tr-count"><?= count($formations) ?> formation(s)</span>
  </form>

  <?php if ($uid && $search->hasCriteria()): ?>
  <form class="tr-save" method="post" action="<?= e(url('training-search-form')) ?>" data-tvalidate novalidate>
    <?= csrfField() ?>
    <h4>Enregistrer cette recherche</h4>
    <input type="hidden" name="keyword" value="<?= e($search->getKeyword()) ?>"><input type="hidden" name="level" value="<?= e($search->getLevel()) ?>">
    <input type="hidden" name="max_h" value="<?= e((string) ($search->getMaxDurationH() ?? '')) ?>"><input type="hidden" name="only_open" value="<?= $search->getOnlyOpen() ? '1' : '' ?>">
    <div class="tr-tools"><label class="tr-field">Nom de la recherche<input name="label" required data-label="Le nom" data-min="3" data-max="80" placeholder="ex. Irrigation débutant"></label>
      <button class="btn btn-lime" type="submit">Enregistrer</button></div>
  </form>
  <?php endif; ?>

  <?php if ($saved): ?>
  <div class="tr-save"><h4>Mes recherches enregistrées (<?= count($saved) ?>/<?= TrainingSearch::MAX_PER_USER ?>)</h4>
    <ul class="tr-saved">
      <?php foreach ($saved as $s): ?>
      <li><a href="<?= e(url('training') . '?' . $s->queryString()) ?>"><?= e($s->getLabel()) ?></a>
        <form class="inline-form" method="post" action="<?= e(url('training-search-delete')) ?>" data-confirm="Supprimer la recherche « <?= e($s->getLabel()) ?> » ?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $s->getId() ?>"><button class="act del link-btn" type="submit">Supprimer</button></form></li>
      <?php endforeach; ?>
    </ul></div>
  <?php endif; ?>

  <?php if ($mine): ?>
  <h3 class="tbl-title">Mes formations (<?= count($mine) ?>)</h3>
  <div class="tr-mine"><table class="tbl"><thead><tr><th>Formation</th><th>Statut</th><th>Progression</th><th class="r">Actions</th></tr></thead><tbody>
    <?php foreach ($mine as $m): ?>
    <tr><td><a class="tr-course-link" href="<?= e(url('training-formation', ['id' => (int) $m['course_id']])) ?>"><?= e($m['course_title']) ?></a><span class="cell-sub"><?= e($m['course_level']) ?> · <?= (int) $m['course_duration'] ?> h</span></td>
      <td><?= trStatusChip($m['status']) ?></td><td><?= trProgress((int) $m['progress']) ?></td>
      <td class="r"><a class="act" href="<?= e(url('training-formation', ['id' => (int) $m['course_id']])) ?>">Continuer</a>
        <?php if ($m['status'] !== 'Terminé'): ?><form class="inline-form" method="post" action="<?= e(url('training-cancel')) ?>" data-confirm="Annuler votre inscription à « <?= e($m['course_title']) ?> » ?"><?= csrfField() ?><input type="hidden" name="enrollment_id" value="<?= (int) $m['id'] ?>"><button class="tr-cancel" type="submit">Annuler</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>

  <div class="tr-grid">
    <?php foreach ($formations as $f) echo trFormationCard($f, $enr[(int) $f['id']] ?? null); ?>
  </div>
  <?php if (!$formations): ?><p class="tr-empty">Aucune formation ne correspond à votre recherche.</p><?php endif; ?>
  <?php if (!$uid): ?><p class="tr-empty"><a href="<?= e(url('login')) ?>">Connectez-vous</a> pour vous inscrire, suivre votre progression et poser vos questions au formateur.</p><?php endif; ?>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
