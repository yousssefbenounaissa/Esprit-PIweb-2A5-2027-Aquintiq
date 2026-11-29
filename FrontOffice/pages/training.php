<?php
/** Front Office – Formations. Variables : $courses, $mine, $me, $search, $courseLinks, $courseReviews, $myReviews */
$page    = url('training');
$enrChip = fn(string $s) => '<span class="tr-chip ' . ['Terminé' => 'ok', 'En cours' => 'info', 'Inscrit' => 'info', 'Annulé' => 'off'][$s] . '">' . e($s) . '</span>';
$myActive = array_filter($mine, fn($n) => $n['status'] !== 'Annulé');
?>
<link rel="stylesheet" href="<?= asset('css/training.css') ?>">
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('book', 40) ?></span><h1>Formations</h1><p class="lead">Des cours courts pour les jeunes agriculteurs : cultures, calendrier, irrigation.</p></div></header>

<section class="wrap">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

  <?php if ($me && $myActive): ?>
    <h3 class="tbl-title">Mes formations</h3>
    <div class="tr-mine"><table class="tbl">
      <thead><tr><th>Cours</th><th>Niveau</th><th>Statut</th><th>Progression</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($myActive as $n): ?>
        <tr>
          <td><button class="tr-course-link" type="button" data-open-course="course-dialog-<?= (int) $n['course_id'] ?>"><?= e($n['course_title']) ?></button></td>
          <td><?= e($n['course_level']) ?></td>
          <td><?= $enrChip((string) $n['status']) ?></td>
          <td><div class="progress-row"><div class="progress"><span style="width:<?= (int) $n['progress'] ?>%"></span></div><small><?= (int) $n['progress'] ?> %</small></div></td>
          <td>
            <?php if ($n['status'] !== 'Terminé'): ?>
            <form method="post" action="<?= e($page) ?>" data-confirm="Annuler votre inscription à « <?= e($n['course_title']) ?> » ?"><?= csrfField() ?>
              <input type="hidden" name="action" value="cancel"><input type="hidden" name="enrollment_id" value="<?= (int) $n['id'] ?>">
              <button class="tr-cancel" type="submit">Annuler</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
  <?php elseif (!$me): ?>
    <p class="note">Pour vous inscrire à une formation, <a href="<?= e(url('login')) ?>"><strong>connectez-vous</strong></a> ou créez un compte.</p>
  <?php endif; ?>

  <?php if ($me && $trainerThreads): ?>
    <h3 class="tbl-title">Questions sur mes formations</h3>
    <div class="tr-mine"><table class="tbl"><thead><tr><th>Formation</th><th>Apprenant</th><th>Dernier message</th><th>Non lus</th><th></th></tr></thead><tbody>
      <?php foreach ($trainerThreads as $courseId => $threads): foreach ($threads as $thread): ?>
        <tr><td><?= e($detailCourses[$courseId]['title'] ?? '') ?></td><td><?= e($thread['farmer_name']) ?></td><td><?= e(mb_strimwidth($thread['last_body'], 0, 80, '…')) ?></td><td><?= (int) $thread['unread_count'] ?></td><td><button class="btn tr-btn-red" type="button" data-open-course="course-dialog-<?= (int) $courseId ?>">Ouvrir et répondre</button></td></tr>
      <?php endforeach; endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>

  <h3 class="tbl-title">Recherche active</h3>
  <form class="tr-tools" id="trSearchForm" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="page" value="training">
    <input type="search" name="q" value="<?= e($search->getKeyword()) ?>" maxlength="80" placeholder="Mot-clé (titre ou description)…" aria-label="Mot-clé">
    <select name="level" aria-label="Filtrer par niveau">
      <option value="">Tous les niveaux</option>
      <?php foreach (App\Models\Course::LEVELS as $l): ?><option value="<?= e($l) ?>" <?= $search->getLevel() === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <input type="number" name="max_h" min="1" max="200" step="1" inputmode="numeric" value="<?= e((string) ($search->getMaxDuration() ?? '')) ?>" placeholder="Durée max (h)" aria-label="Durée maximale en heures">
    <label class="tr-check"><input type="checkbox" name="open" value="1" <?= $search->isOnlyOpen() ? 'checked' : '' ?>> Places disponibles</label>
    <button class="btn btn-green" type="submit">Rechercher</button>
    <button class="btn tr-btn-blue" type="button" data-reset-search <?= $search->hasCriteria() ? '' : 'hidden' ?>>Réinitialiser</button>
  </form>
  <p class="tr-search-status" id="trSearchStatus" role="status" aria-live="polite" hidden></p>

  <?php include __DIR__ . '/training-catalogue.php'; ?>

  <h3 class="tbl-title">Mes recherches</h3>
  <?php if (!$me): ?>
    <p class="note">Connectez-vous pour enregistrer une recherche et la relancer plus tard.</p>
  <?php else:
    $sv = fn(string $k) => (string) ($saveForm[$k] ?? '');
    $es = fn(string $k) => isset($errS[$k]) ? '<span class="field-error">' . e($errS[$k]) . '</span>' : '';
    $cs = fn(string $k) => isset($errS[$k]) ? 'invalid' : '';
  ?>
    <section class="tr-save" id="saved-search">
      <h4><?= !empty($saveForm['id']) ? 'Modifier la recherche' : 'Enregistrer cette recherche' ?></h4>
      <form class="tr-tools" method="post" action="<?= e($page) ?>" data-tvalidate novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= !empty($saveForm['id']) ? 'search_update' : 'search_create' ?>">
        <?php if (!empty($saveForm['id'])): ?><input type="hidden" name="id" value="<?= (int) $saveForm['id'] ?>"><?php endif; ?>
        <input name="label" value="<?= e($sv('label')) ?>" required maxlength="80" data-label="Le nom" data-min="3" data-max="80" placeholder="Nom de la recherche" aria-label="Nom de la recherche" class="<?= $cs('label') ?>">
        <?= $es('label') ?>
        <input name="keyword" value="<?= e($sv('keyword')) ?>" maxlength="80" data-label="Le mot-clé" data-max="80" placeholder="Mot-clé" aria-label="Mot-clé enregistré" class="<?= $cs('keyword') ?>">
        <?= $es('keyword') ?>
        <select name="level" data-label="Le niveau" aria-label="Niveau enregistré" class="<?= $cs('level') ?>">
          <option value="">Tous les niveaux</option>
          <?php foreach (App\Models\Course::LEVELS as $l): ?><option value="<?= e($l) ?>" <?= $sv('level') === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <?= $es('level') ?>
        <input type="number" name="max_h" min="1" max="200" step="1" inputmode="numeric" value="<?= e($sv('max_h')) ?>" data-label="La durée max" data-int data-num-min="1" data-num-max="200" placeholder="Durée max (h)" aria-label="Durée max enregistrée" class="<?= $cs('max_h') ?>">
        <?= $es('max_h') ?>
        <label class="tr-check"><input type="checkbox" name="only_open" value="1" <?= $sv('only_open') === '1' ? 'checked' : '' ?>> Places disponibles</label>
        <button class="btn btn-green" type="submit"><?= !empty($saveForm['id']) ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if (!empty($saveForm['id'])): ?><a class="btn btn-ghost" href="<?= e($page) ?>#saved-search">Annuler</a><?php endif; ?>
      </form>
    </section>

    <?php if ($saved): ?>
    <div class="tr-mine"><table class="tbl">
      <thead><tr><th>Nom</th><th>Critères</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($saved as $s):
        $bits = [];
        if ($s->getKeyword() !== '') $bits[] = '« ' . $s->getKeyword() . ' »';
        if ($s->getLevel() !== '') $bits[] = $s->getLevel();
        if ($s->getMaxDuration() !== null) $bits[] = '≤ ' . $s->getMaxDuration() . ' h';
        if ($s->isOnlyOpen()) $bits[] = 'places libres';
        $qs = $s->queryString();
      ?>
        <tr>
          <td><?= e($s->getLabel()) ?></td>
          <td><?= e($bits ? implode(' · ', $bits) : '—') ?></td>
          <td class="r">
            <a class="act tr-run-search" href="<?= e(url('training' . ($qs !== '' ? '&' . $qs : ''))) ?>">Lancer</a>
            <a class="act" href="<?= e(url('training&edit_search=' . (int) $s->getId())) ?>#saved-search">Modifier</a>
            <form class="inline-form" method="post" action="<?= e($page) ?>" data-confirm="Supprimer la recherche « <?= e($s->getLabel()) ?> » ?"><?= csrfField() ?>
              <input type="hidden" name="action" value="search_delete"><input type="hidden" name="id" value="<?= (int) $s->getId() ?>">
              <button class="act del link-btn" type="submit">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php else: ?>
      <p class="note">Aucune recherche enregistrée. Lancez une recherche puis donnez-lui un nom.</p>
    <?php endif; ?>
  <?php endif; ?>
</section>
<script src="<?= asset('js/training.js') ?>" defer></script>
