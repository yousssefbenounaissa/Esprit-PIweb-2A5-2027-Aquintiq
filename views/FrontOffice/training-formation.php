<?php
// Formations – détail d'une formation : cours, progression, avis, questions au formateur. ?id=3 (&course=7 pour ouvrir un cours)
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/training-ui.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/CourseController.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';
require_once __DIR__ . '/../../controllers/CourseReviewController.php';
require_once __DIR__ . '/../../controllers/CourseChatController.php';

$me = $_SESSION['user'] ?? null; $uid = $me ? (int) $me['id'] : 0;
$fid = (int) ($_GET['id'] ?? 0);
try {
    $fC = new FormationController();
    $f = $fC->getFormationById($fid);
    if (!$f || ($f['status'] !== 'Publié' && !($me && ((int) $f['trainer_id'] === $uid || $me['role'] === 'Administrateur')))) notFound();
    $courses = (new CourseController())->getCoursesByFormationIds([$fid])[$fid] ?? [];
    $links = (new CourseController())->getLinks(array_column($courses, 'id'));
    $en = $uid ? (new EnrollmentController())->findFor($fid, $uid) : null;
    $active = $en && $en['status'] !== 'Annulé';
    $reviews = (new CourseReviewController())->getByFormationIds([$fid])[$fid] ?? [];
    $myReview = $uid ? (new CourseReviewController())->forUserFormation($uid, $fid) : null;
    $isTrainer = $me && ((int) $f['trainer_id'] === $uid || $me['role'] === 'Administrateur');
    $chat = new CourseChatController(); $messages = []; $threads = [];
    if ($active && $me['role'] === 'Agriculteur') { $chat->markReadByFarmer($fid, $uid); $messages = $chat->getMessages($fid, $uid); }
    if ($isTrainer) {
        foreach ($chat->getInbox() as $t) if ((int) $t['course_id'] === $fid) { $chat->markReadByInstructor($fid, (int) $t['farmer_id']); $threads[(int) $t['farmer_id']] = ['name' => $t['farmer_name'], 'msgs' => $chat->getMessages($fid, (int) $t['farmer_id'])]; }
    }
} catch (PDOException $e) {
    flash('err', 'Base de données indisponible ou tables manquantes : importez database/update-formations.sql.');
    redirect('training');
}
$done = EnrollmentController::completedIds($en);
$openId = (int) ($_GET['course'] ?? 0); $open = null;
foreach ($courses as $c) if ((int) $c['id'] === $openId) $open = $c;
$canRead = $active || $isTrainer;
if (!$canRead) $open = null;
$left = max(0, (int) $f['capacity'] - (int) $f['seats_taken']);
$flash = takeFlash();
$title = $f['title'] . ' | Formations | AQUINTIQ'; $currentPage = 'training';
require __DIR__ . '/includes/top.php';
?>
<header class="page-head mod-head"><div class="wrap"><span class="mod-ic"><?= icon('book', 40) ?></span><h1><?= e($f['title']) ?></h1>
  <p class="lead"><?= e($f['level']) ?> · <?= (int) $f['duration_h'] ?> h · Formateur : <?= e($f['trainer_name']) ?> <?= $f['status'] === 'Brouillon' ? trStatusChip('Brouillon') : '' ?></p></div></header>
<section class="wrap tr-detail">
  <?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
  <a class="tr-course-back" href="<?= e(url('training')) ?>">← Retour au catalogue</a>

  <div class="tr-dialog-layout">
    <div class="tr-dialog-main">
      <?php if (!empty($f['description'])): ?><p><?= nl2br(e((string) $f['description'])) ?></p><?php endif; ?>

      <?php if ($active): ?>
        <div class="tr-formation-progress"><div class="progress-row"><span>Votre progression</span><?= trProgress((int) $en['progress']) ?> <?= trStatusChip($en['status']) ?></div>
          <?php if ($en['status'] !== 'Terminé'): ?><form class="inline-form" method="post" action="<?= e(url('training-cancel')) ?>" data-confirm="Annuler votre inscription ?"><?= csrfField() ?><input type="hidden" name="enrollment_id" value="<?= (int) $en['id'] ?>"><button class="tr-cancel" type="submit">Annuler mon inscription</button></form><?php endif; ?></div>
      <?php elseif ($f['status'] === 'Publié' && !$isTrainer): ?>
        <div class="tr-formation-progress"><b><?= $left ?></b> place(s) libre(s) sur <?= (int) $f['capacity'] ?>.
          <?php if (!$uid): ?><a href="<?= e(url('login')) ?>">Connectez-vous</a> pour vous inscrire.
          <?php elseif ($left > 0): ?><form class="inline-form" method="post" action="<?= e(url('training-enroll')) ?>"><?= csrfField() ?><input type="hidden" name="formation_id" value="<?= $fid ?>"><button class="btn btn-green" type="submit">S’inscrire</button></form>
          <?php else: ?><span class="tr-chip warn">Formation complète</span><?php endif; ?></div>
      <?php endif; ?>

      <section class="tr-formation-course-list"><h3>Cours (<?= count($courses) ?>)</h3>
        <ol>
        <?php foreach ($courses as $i => $c): $isDone = in_array((int) $c['id'], $done, true); ?>
          <li><?php if ($canRead): ?><a class="tr-lesson-row <?= $isDone ? 'is-complete' : '' ?>" href="<?= e(url('training-formation', ['id' => $fid, 'course' => (int) $c['id']])) ?>#lesson">
            <span class="tr-lesson-copy"><strong><?= ($i + 1) . '. ' . e($c['title']) ?></strong><small><?= (int) $c['duration_h'] ?> h<?= $isDone ? ' · terminé' : '' ?></small>
              <?php if (!empty($c['description'])): ?><span class="tr-lesson-summary"><?= e(mb_strimwidth((string) $c['description'], 0, 140, '…')) ?></span><?php endif; ?></span>
            <span class="tr-lesson-action"><?= $isDone ? '✓' : 'Ouvrir <span>→</span>' ?></span></a>
          <?php else: ?><div class="tr-lesson-row"><span class="tr-lesson-copy"><strong><?= ($i + 1) . '. ' . e($c['title']) ?></strong><small><?= (int) $c['duration_h'] ?> h</small></span><span class="tr-lesson-action">🔒</span></div><?php endif; ?></li>
        <?php endforeach; ?>
        <?php if (!$courses): ?><li class="tr-empty">Aucun cours n’est encore publié pour cette formation.</li><?php endif; ?>
        </ol>
        <?php if (!$canRead && $courses): ?><p class="tr-search-status">Inscrivez-vous pour ouvrir les cours.</p><?php endif; ?>
      </section>

      <?php if ($open): $ol = $links[(int) $open['id']] ?? []; ?>
      <section class="tr-lesson-content" id="lesson">
        <h3><?= e($open['title']) ?></h3>
        <?= trVideo($open['video_url'] ?? null, $open['title']) ?>
        <?php if (!empty($open['description'])): ?><p><?= nl2br(e((string) $open['description'])) ?></p><?php endif; ?>
        <?php if (!empty($open['article'])): ?><div class="tr-article"><h3>Article</h3><div class="tr-article-text"><?= nl2br(e((string) $open['article'])) ?></div></div><?php endif; ?>
        <?php if ($ol): ?><div class="tr-resources"><h3>Ressources</h3><ul><?php foreach ($ol as $u): ?><li><a href="<?= e($u) ?>" target="_blank" rel="noopener noreferrer"><?= e($u) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if ($active && !in_array((int) $open['id'], $done, true)): ?>
          <form method="post" action="<?= e(url('training-lesson-done')) ?>"><?= csrfField() ?><input type="hidden" name="formation_id" value="<?= $fid ?>"><input type="hidden" name="course_id" value="<?= (int) $open['id'] ?>"><button class="btn btn-green" type="submit">Marquer ce cours comme terminé</button></form>
        <?php elseif ($active): ?><p><span class="tr-chip ok">Cours terminé</span></p><?php endif; ?>
      </section>
      <?php endif; ?>

      <?php if ($active && $me['role'] === 'Agriculteur'): ?>
      <section class="tr-course-chat"><h3>Une question au formateur ?</h3>
        <div class="tr-chat-messages"><?php foreach ($messages as $m) echo trBubble($m); ?><?php if (!$messages): ?><small>Aucun message pour le moment.</small><?php endif; ?></div>
        <form class="tr-chat-form" method="post" action="<?= e(url('training-question')) ?>" data-tvalidate novalidate><?= csrfField() ?><input type="hidden" name="formation_id" value="<?= $fid ?>">
          <label>Votre question<textarea name="body" required data-label="La question" data-max="2000"></textarea></label><button class="btn btn-green" type="submit">Envoyer</button></form>
      </section>
      <?php endif; ?>

      <?php if ($isTrainer): ?>
      <section class="tr-course-chat"><h3>Questions des apprenants</h3>
        <?php foreach ($threads as $farmerId => $t): ?>
        <details class="tr-chat-thread" open><summary><strong><?= e($t['name']) ?></strong></summary>
          <div class="tr-chat-messages"><?php foreach ($t['msgs'] as $m) echo trBubble($m); ?></div>
          <form class="tr-chat-form" method="post" action="<?= e(url('training-answer')) ?>" data-tvalidate novalidate><?= csrfField() ?><input type="hidden" name="formation_id" value="<?= $fid ?>"><input type="hidden" name="farmer_id" value="<?= (int) $farmerId ?>">
            <label>Votre réponse<textarea name="body" required data-label="La réponse" data-max="2000"></textarea></label><button class="btn btn-green" type="submit">Répondre</button></form></details>
        <?php endforeach; ?>
        <?php if (!$threads): ?><small>Aucune question pour le moment.</small><?php endif; ?>
      </section>
      <?php endif; ?>
    </div>

    <aside class="tr-dialog-sidebar">
      <section class="tr-reviews"><h3>Avis <small>(<?= count($reviews) ?>)</small></h3>
        <?php if ($reviews): ?><div class="tr-review-summary"><span class="tr-review-average"><?= number_format((float) $f['average_rating'], 1, ',', '') ?></span><div><?= trStars((float) $f['average_rating']) ?><small><?= (int) $f['review_count'] ?> avis</small></div></div><?php endif; ?>
        <?php foreach ($reviews as $r): ?><div class="tr-review"><div><strong><?= e($r['user_name']) ?></strong> <?= trStars((float) $r['rating']) ?></div><?php if (!empty($r['comment'])): ?><p><?= e((string) $r['comment']) ?></p><?php endif; ?></div><?php endforeach; ?>
        <?php if (!$reviews): ?><small>Pas encore d’avis.</small><?php endif; ?>
        <?php if ($active): ?>
        <form class="tr-review-form" method="post" action="<?= e(url('training-review')) ?>"><?= csrfField() ?><input type="hidden" name="formation_id" value="<?= $fid ?>">
          <fieldset class="tr-star-picker"><legend><?= $myReview ? 'Modifier mon avis' : 'Donner mon avis' ?></legend>
            <?php for ($n = 5; $n >= 1; $n--): ?><input type="radio" id="star<?= $n ?>" name="rating" value="<?= $n ?>" <?= (int) ($myReview['rating'] ?? 0) === $n ? 'checked' : '' ?>><label for="star<?= $n ?>" title="<?= $n ?> étoile(s)">★</label><?php endfor; ?></fieldset>
          <label>Commentaire (facultatif)<textarea name="comment" maxlength="1000"><?= e((string) ($myReview['comment'] ?? '')) ?></textarea></label>
          <button class="btn btn-green" type="submit">Enregistrer mon avis</button></form>
        <?php endif; ?>
      </section>
    </aside>
  </div>
</section>
<?php
$extraScripts = '<script src="' . asset('js/training.js') . '"></script>';
require __DIR__ . '/includes/bottom.php';
