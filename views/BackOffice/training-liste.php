<?php
// Formations (Back Office) : formations, cours, inscriptions, avis et questions des apprenants.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/CourseController.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';
require_once __DIR__ . '/../../controllers/CourseReviewController.php';
require_once __DIR__ . '/../../controllers/CourseChatController.php';

requireRole('Administrateur');
require_once __DIR__ . '/../../includes/demo-seed.php'; demoSeedFormations();
$search = new TrainingSearch(0);
$search->applyQuery($_GET);
$formations = $courses = $enrollments = $reviews = $inbox = [];
try {
    $formations  = (new FormationController())->searchFormations($search, false);
    $courses     = (new CourseController())->getAllCourses();
    $enrollments = (new EnrollmentController())->getAllDetailed();
    $reviews     = (new CourseReviewController())->getAllForAdmin();
    $inbox       = (new CourseChatController())->getInbox();
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible ou tables manquantes : importez database/update-formations.sql.');
}
$flash = takeFlash();
$del = fn(string $type, int $id, string $msg) => '<form class="inline-form" method="post" action="' . e(url('admin-training-delete')) . '" data-confirm="' . e($msg) . '">' . csrfField()
    . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . $id . '"><button class="act del link-btn" type="submit">Supprimer</button></form>';
$title = 'Admin – Formations | AQUINTIQ'; $currentPage = 'admin-training';
require __DIR__ . '/partials/top.php';
?>
<section class="content">
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-title mod-title"><span class="mod-ic"><?= icon('book', 28) ?></span><div><h1>Formations</h1><p>Gérer les formations, leurs cours, les inscriptions, les avis et les questions des apprenants.</p></div></div>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Formations (<?= count($formations) ?>)</h2>
    <form class="eq-filter" method="get" action="<?= e(url('admin-training')) ?>">
      <input type="search" name="q" value="<?= e($search->getKeyword()) ?>" placeholder="Titre, description, cours…" aria-label="Rechercher">
      <select name="level" aria-label="Niveau"><option value="">Tous les niveaux</option><?php foreach (Formation::LEVELS as $l): ?><option <?= $search->getLevel() === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <select name="status" aria-label="Statut"><option value="">Tous les statuts</option><?php foreach (Formation::STATUSES as $s): ?><option <?= $search->getStatusFilter() === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
      <button class="btn-sec" type="submit">Filtrer</button>
      <a class="btn-add" href="<?= e(url('admin-formation-form')) ?>">+ Ajouter</a>
    </form></div>
  <table class="tbl"><thead><tr><th>Titre</th><th>Niveau</th><th>Formateur</th><th>Durée</th><th>Places</th><th>Note</th><th>Statut</th><th class="r">Actions</th></tr></thead><tbody>
  <?php foreach ($formations as $f): ?>
    <tr><td><strong><?= e($f['title']) ?></strong><span class="cell-sub"><?= (int) $f['course_count'] ?> cours</span></td><td><?= e($f['level']) ?></td><td><?= e($f['trainer_name']) ?></td><td><?= (int) $f['duration_h'] ?> h</td>
      <td><?= (int) $f['seats_taken'] ?>/<?= (int) $f['capacity'] ?></td><td><?= (int) $f['review_count'] ? number_format((float) $f['average_rating'], 1, ',', '') . ' ★' : '—' ?></td><td><?= trStatusChip($f['status']) ?></td>
      <td class="r"><a class="act" href="<?= e(url('admin-formation-form', ['id' => (int) $f['id']])) ?>">Modifier</a><?= $del('formation', (int) $f['id'], 'Supprimer la formation « ' . $f['title'] . ' » et ses cours ?') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$formations): ?><tr><td colspan="8" class="tr-empty">Aucune formation.</td></tr><?php endif; ?>
  </tbody></table>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Cours (<?= count($courses) ?>)</h2><a class="btn-add" href="<?= e(url('admin-lesson-form')) ?>">+ Ajouter</a></div>
  <table class="tbl"><thead><tr><th>Ordre</th><th>Cours</th><th>Formation</th><th>Durée</th><th>Vidéo</th><th class="r">Actions</th></tr></thead><tbody>
  <?php foreach ($courses as $c): ?>
    <tr><td><?= (int) $c['sort_order'] ?></td><td><strong><?= e($c['title']) ?></strong></td><td><?= e($c['formation_title']) ?></td><td><?= (int) $c['duration_h'] ?> h</td><td><?= !empty($c['video_url']) ? 'Oui' : '—' ?></td>
      <td class="r"><a class="act" href="<?= e(url('admin-lesson-form', ['id' => (int) $c['id']])) ?>">Modifier</a><?= $del('lesson', (int) $c['id'], 'Supprimer le cours « ' . $c['title'] . ' » ?') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$courses): ?><tr><td colspan="6" class="tr-empty">Aucun cours.</td></tr><?php endif; ?>
  </tbody></table>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Inscriptions (<?= count($enrollments) ?>)</h2><a class="btn-add" href="<?= e(url('admin-enrollment-form')) ?>">+ Ajouter</a></div>
  <table class="tbl"><thead><tr><th>Apprenant</th><th>Formation</th><th>Statut</th><th>Progression</th><th class="r">Actions</th></tr></thead><tbody>
  <?php foreach ($enrollments as $en): ?>
    <tr><td><strong><?= e($en['user_name']) ?></strong><span class="cell-sub"><?= e($en['user_email']) ?></span></td><td><?= e($en['course_title']) ?></td><td><?= trStatusChip($en['status']) ?></td><td><?= trProgress((int) $en['progress']) ?></td>
      <td class="r"><a class="act" href="<?= e(url('admin-enrollment-form', ['id' => (int) $en['id']])) ?>">Modifier</a><?= $del('enrollment', (int) $en['id'], 'Supprimer cette inscription ?') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$enrollments): ?><tr><td colspan="5" class="tr-empty">Aucune inscription.</td></tr><?php endif; ?>
  </tbody></table>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Avis (<?= count($reviews) ?>)</h2></div>
  <table class="tbl"><thead><tr><th>Apprenant</th><th>Formation</th><th>Note</th><th>Commentaire</th><th class="r">Actions</th></tr></thead><tbody>
  <?php foreach ($reviews as $r): ?>
    <tr><td><?= e($r['user_name']) ?></td><td><?= e($r['course_title']) ?></td><td><?= trStars((float) $r['rating']) ?></td><td><?= e((string) ($r['comment'] ?? '')) ?></td>
      <td class="r"><?= $del('review', (int) $r['id'], 'Supprimer cet avis ?') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$reviews): ?><tr><td colspan="5" class="tr-empty">Aucun avis.</td></tr><?php endif; ?>
  </tbody></table>
</section>

<section class="card tcard alt" id="questions">
  <div class="tcard-head"><h2>Questions des apprenants (<?= count($inbox) ?>)</h2></div>
  <table class="tbl"><thead><tr><th>Apprenant</th><th>Formation</th><th>Dernier message</th><th>Non lus</th><th class="r">Actions</th></tr></thead><tbody>
  <?php foreach ($inbox as $t): ?>
    <tr><td><?= e($t['farmer_name']) ?></td><td><?= e($t['course_title']) ?></td><td><?= e(mb_strimwidth((string) $t['last_body'], 0, 80, '…')) ?></td><td><?= (int) $t['unread_count'] ? '<span class="tr-chat-unread">' . (int) $t['unread_count'] . ' nouveau(x)</span>' : '—' ?></td>
      <td class="r"><a class="act" href="<?= e(url('admin-training-chat', ['formation' => (int) $t['course_id'], 'farmer' => (int) $t['farmer_id']])) ?>">Ouvrir</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$inbox): ?><tr><td colspan="5" class="tr-empty">Aucune question.</td></tr><?php endif; ?>
  </tbody></table>
</section>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/partials/bottom.php';
