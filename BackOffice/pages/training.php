<?php
/** Back Office – Formations. Variables : $courses, $listedCourses, $courseFilter, $enrollments, $reviews, $users, $trainers, $roleName, $editCourse, $editEnr, $editLinks */
$fc  = fn(string $k) => $oldC[$k] ?? ($editCourse[$k] ?? '');
$fe  = fn(string $k) => $oldE[$k] ?? ($editEnr[$k] ?? '');
$ec  = fn(string $k) => isset($errC[$k]) ? '<span class="field-error">' . e($errC[$k]) . '</span>' : '';
$ee  = fn(string $k) => isset($errE[$k]) ? '<span class="field-error">' . e($errE[$k]) . '</span>' : '';
$cc  = fn(string $k) => isset($errC[$k]) ? 'invalid' : '';
$fcLinks = $oldC['links'] ?? implode("\n", $editLinks ?? []);
$ecourse = fn(string $k) => isset($errC[$k]) ? '<span class="field-error">' . e($errC[$k]) . '</span>' : '';
$ce  = fn(string $k) => isset($errE[$k]) ? 'invalid' : '';
$enrChip = fn(string $s) => '<span class="tr-chip ' . ['Terminé' => 'ok', 'En cours' => 'info', 'Inscrit' => 'info', 'Annulé' => 'off'][$s] . '">' . e($s) . '</span>';
$page = url('admin-training');
$videoValue = (string) $fc('video_url');
$isUploadedVideo = str_starts_with($videoValue, 'uploads/training/');
?>
<link rel="stylesheet" href="<?= asset('css/training.css') ?>">
<section class="content">
<div class="page-title mod-title"><span class="mod-ic"><?= icon('book', 28) ?></span><div><h1>Formations</h1><p>Gérer les cours et les inscriptions des apprenants.</p></div></div>
<?php if (!empty($flash)): ?><div class="flash <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>

<!-- ===================== COURS ===================== -->
<section class="card tcard" id="courses">
  <div class="tcard-head"><h2><?= $editCourse ? 'Modifier le cours #' . (int) $editCourse['id'] : 'Ajouter un cours' ?></h2>
    <?php if ($editCourse): ?><a class="btn-sec" href="<?= e($page) ?>">Annuler</a><?php endif; ?></div>
  <form class="bform" method="post" action="<?= e($page) ?>" enctype="multipart/form-data" data-tvalidate novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="<?= $editCourse ? 'course_update' : 'course_create' ?>">
    <?php if ($editCourse): ?><input type="hidden" name="id" value="<?= (int) $editCourse['id'] ?>"><?php endif; ?>

    <label class="span2">Titre du cours<input name="title" value="<?= e($fc('title')) ?>" required maxlength="120" data-label="Le titre" data-min="3" data-max="120" class="<?= $cc('title') ?>"><?= $ec('title') ?></label>
    <label>Formateur<select name="trainer_id" required data-label="Le formateur" class="<?= $cc('trainer_id') ?>">
      <option value="">— choisir —</option>
      <?php foreach ($trainers as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) $fc('trainer_id') === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= e($roleName[$t['role_id']] ?? '') ?>)</option><?php endforeach; ?>
    </select><?= $ec('trainer_id') ?></label>
    <label>Niveau<select name="level" required data-label="Le niveau" class="<?= $cc('level') ?>">
      <?php foreach (App\Models\Course::LEVELS as $l): ?><option <?= ($fc('level') ?: 'Débutant') === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select><?= $ec('level') ?></label>
    <label>Durée (heures)<input type="number" inputmode="numeric" name="duration_h" min="1" max="200" step="1" value="<?= e((string) $fc('duration_h')) ?>" required data-label="La durée" data-int data-num-min="1" data-num-max="200" class="<?= $cc('duration_h') ?>"><?= $ec('duration_h') ?></label>
    <label>Places maximum<input type="number" inputmode="numeric" name="capacity" min="1" max="500" step="1" value="<?= e((string) ($fc('capacity') !== '' ? $fc('capacity') : 30)) ?>" required data-label="Le nombre de places" data-int data-num-min="1" data-num-max="500" class="<?= $cc('capacity') ?>"><?= $ec('capacity') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $cc('status') ?>">
      <?php foreach (App\Models\Course::STATUSES as $s): ?><option <?= ($fc('status') ?: 'Publié') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $ec('status') ?></label>
    <label class="span2">Description (facultatif)<textarea name="description" maxlength="1000" data-label="La description" data-max="1000" class="<?= $cc('description') ?>"><?= e((string) $fc('description')) ?></textarea><?= $ec('description') ?></label>
    <label class="span2">Lien vidéo YouTube ou URL MP4<input type="url" name="video_url" value="<?= $isUploadedVideo ? '' : e($videoValue) ?>" maxlength="500" placeholder="https://youtu.be/…" class="<?= $cc('video_url') ?>"><?= $ecourse('video_url') ?></label>
    <label class="span2">Ou importer une vidéo depuis votre ordinateur (MP4 ou WebM, 100 Mo maximum)<input type="file" name="video_file" accept="video/mp4,video/webm,.mp4,.webm" class="<?= $cc('video_file') ?>"><?php if ($isUploadedVideo): ?><small>Une vidéo importée est déjà associée à ce cours. Importer un nouveau fichier la remplacera.</small><?php endif; ?><?= $ecourse('video_file') ?></label>
    <label class="span2">Article détaillé<textarea name="article" maxlength="12000" rows="8" placeholder="Rédigez le contenu de la formation…" class="<?= $cc('article') ?>"><?= e((string) $fc('article')) ?></textarea><?= $ecourse('article') ?></label>
    <label class="span2">Liens utiles (une URL HTTP ou HTTPS par ligne, 10 maximum)<textarea name="links" rows="4" placeholder="https://…" class="<?= $cc('links') ?>"><?= e((string) $fcLinks) ?></textarea><?= $ecourse('links') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $editCourse ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Liste des cours (<?= count($listedCourses) ?>)</h2></div>
  <form class="tr-tools" method="get" action="<?= e(BASE_URL . '/index.php') ?>">
    <input type="hidden" name="page" value="admin-training">
    <input type="search" name="q" value="<?= e($courseFilter->getKeyword()) ?>" maxlength="80" placeholder="Rechercher un cours…" aria-label="Rechercher un cours">
    <select name="level" aria-label="Niveau">
      <option value="">Tous les niveaux</option>
      <?php foreach (App\Models\Course::LEVELS as $l): ?><option value="<?= e($l) ?>" <?= $courseFilter->getLevel() === $l ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <select name="status" aria-label="Statut">
      <option value="">Tous les statuts</option>
      <?php foreach (App\Models\Course::STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $courseFilter->getStatusFilter() === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select>
    <label class="tr-check"><input type="checkbox" name="open" value="1" <?= $courseFilter->isOnlyOpen() ? 'checked' : '' ?>> Places disponibles</label>
    <button class="btn-add" type="submit">Rechercher</button>
    <?php if ($courseFilter->hasCriteria() || $courseFilter->getStatusFilter() !== ''): ?><a class="btn-sec" href="<?= e($page) ?>">Réinitialiser</a><?php endif; ?>
  </form>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Cours</th><th>Formateur</th><th>Niveau</th><th>Durée</th><th>Places</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($listedCourses as $c): ?>
      <tr>
        <td><?= (int) $c['id'] ?></td>
        <td><?= e($c['title']) ?></td>
        <td><?= e($c['trainer_name']) ?></td>
        <td><?= e($c['level']) ?></td>
        <td><?= (int) $c['duration_h'] ?> h</td>
        <td><?= (int) $c['seats_taken'] ?> / <?= (int) $c['capacity'] ?></td>
        <td><span class="tr-chip <?= $c['status'] === 'Publié' ? 'ok' : 'off' ?>"><?= e($c['status']) ?></span></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-training&edit_course=' . (int) $c['id'])) ?>#courses">Modifier</a>
          <form class="inline-form" method="post" action="<?= e($page) ?>" data-confirm="Supprimer le cours « <?= e($c['title']) ?> » et ses inscriptions terminées ou annulées ?"><?= csrfField() ?>
            <input type="hidden" name="action" value="course_delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$listedCourses): ?><tr><td colspan="8"><?= ($courseFilter->hasCriteria() || $courseFilter->getStatusFilter() !== '') ? 'Aucun cours ne correspond à cette recherche.' : 'Aucun cours pour le moment.' ?></td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="card tcard alt" id="reviews">
  <div class="tcard-head"><h2>Avis des apprenants (<?= count($reviews) ?>)</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>Formation</th><th>Apprenant</th><th>Note</th><th>Avis</th><th>Date</th><th class="r">Action</th></tr></thead>
    <tbody><?php foreach ($reviews as $review): ?>
      <tr><td><?= e($review['course_title']) ?></td><td><?= e($review['user_name']) ?><span class="cell-sub"><?= e($review['user_email']) ?></span></td><td><span class="tr-stars"><?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?></span> <?= (int) $review['rating'] ?>/5</td><td><?= e($review['comment'] ?: '—') ?></td><td><?= e(substr((string) $review['created_at'], 0, 10)) ?></td><td class="r"><form class="inline-form" method="post" action="<?= e($page) ?>" data-confirm="Supprimer cet avis ?"><?= csrfField() ?><input type="hidden" name="action" value="review_delete"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>"><button class="act del link-btn" type="submit">Supprimer</button></form></td></tr>
    <?php endforeach; ?><?php if (!$reviews): ?><tr><td colspan="6">Aucun avis pour le moment.</td></tr><?php endif; ?></tbody>
  </table></div>
</section>

<section class="card tcard alt" id="course-questions">
  <div class="tcard-head"><h2>Questions des apprenants (<?= count($chatThreads) ?>)</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>Formation</th><th>Apprenant</th><th>Dernier message</th><th>Non lus</th><th></th></tr></thead>
    <tbody><?php foreach ($chatThreads as $thread): ?>
      <tr><td><?= e($thread['course_title']) ?></td><td><?= e($thread['farmer_name']) ?></td><td><?= e(mb_strimwidth($thread['last_body'], 0, 90, '…')) ?><span class="cell-sub"><?= e(substr((string) $thread['last_sent_at'], 0, 16)) ?></span></td><td><?= (int) $thread['unread_count'] ?></td><td class="r"><a class="act" href="<?= e(url('admin-training&chat_course=' . (int) $thread['course_id'] . '&chat_farmer=' . (int) $thread['farmer_id'] . '#course-questions')) ?>">Ouvrir</a></td></tr>
    <?php endforeach; ?><?php if (!$chatThreads): ?><tr><td colspan="5">Aucune question reçue pour le moment.</td></tr><?php endif; ?></tbody>
  </table></div>
  <?php if ($chatCourse && $chatFarmer): ?>
    <div class="tr-admin-chat"><h3><?= e($chatCourse['title']) ?> · <?= e($chatFarmer['name']) ?></h3>
      <div class="tr-chat-messages"><?php foreach ($chatMessages as $message): ?><article class="tr-chat-bubble <?= (int) $message['sender_id'] === (int) $chatFarmer['id'] ? 'from-farmer' : 'from-author' ?>"><strong><?= e($message['sender_name']) ?></strong><p><?= nl2br(e($message['body'])) ?></p><time><?= e(substr((string) $message['sent_at'], 0, 16)) ?></time></article><?php endforeach; ?></div>
      <form class="tr-chat-form" method="post" action="<?= e($page) ?>"><?= csrfField() ?><input type="hidden" name="action" value="question_reply"><input type="hidden" name="course_id" value="<?= (int) $chatCourse['id'] ?>"><input type="hidden" name="farmer_id" value="<?= (int) $chatFarmer['id'] ?>"><label for="admin-chat-reply">Répondre à l’apprenant</label><textarea id="admin-chat-reply" name="body" maxlength="2000" required placeholder="Écrivez votre réponse…"></textarea><button class="btn-add" type="submit">Envoyer la réponse</button></form>
    </div>
  <?php endif; ?>
</section>

<!-- ===================== INSCRIPTIONS ===================== -->
<section class="card tcard" id="enrollments">
  <div class="tcard-head"><h2><?= $editEnr ? 'Modifier l’inscription #' . (int) $editEnr['id'] : 'Ajouter une inscription' ?></h2>
    <?php if ($editEnr): ?><a class="btn-sec" href="<?= e($page) ?>#enrollments">Annuler</a><?php endif; ?></div>
  <form class="bform" method="post" action="<?= e($page) ?>" data-tvalidate novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="action" value="<?= $editEnr ? 'enr_update' : 'enr_create' ?>">
    <?php if ($editEnr): ?><input type="hidden" name="id" value="<?= (int) $editEnr['id'] ?>"><?php endif; ?>

    <label>Cours<select name="course_id" required data-label="Le cours" class="<?= $ce('course_id') ?>">
      <option value="">— choisir —</option>
      <?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $fe('course_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?><?= $c['status'] === 'Brouillon' ? ' (brouillon)' : '' ?></option><?php endforeach; ?>
    </select><?= $ee('course_id') ?></label>
    <label>Apprenant<select name="user_id" required data-label="L’apprenant" class="<?= $ce('user_id') ?>">
      <option value="">— choisir —</option>
      <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) $fe('user_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e($roleName[$u['role_id']] ?? '') ?>)</option><?php endforeach; ?>
    </select><?= $ee('user_id') ?></label>
    <label>Statut<select name="status" required data-label="Le statut" class="<?= $ce('status') ?>">
      <?php foreach (App\Models\Enrollment::STATUSES as $s): ?><option <?= ($fe('status') ?: 'Inscrit') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select><?= $ee('status') ?></label>
    <label>Progression (%)<input type="number" inputmode="numeric" name="progress" min="0" max="100" step="1" value="<?= e((string) ($fe('progress') !== '' ? $fe('progress') : 0)) ?>" required data-label="La progression" data-int data-num-min="0" data-num-max="100" class="<?= $ce('progress') ?>"><?= $ee('progress') ?></label>
    <div class="full"><button class="btn-add" type="submit"><?= $editEnr ? 'Enregistrer' : '+ Ajouter' ?></button></div>
  </form>
</section>

<section class="card tcard alt">
  <div class="tcard-head"><h2>Liste des inscriptions (<?= count($enrollments) ?>)</h2></div>
  <div class="t-scroll"><table class="tbl">
    <thead><tr><th>ID</th><th>Apprenant</th><th>Cours</th><th>Statut</th><th>Progression</th><th>Inscrit le</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($enrollments as $n): ?>
      <tr>
        <td><?= (int) $n['id'] ?></td>
        <td><?= e($n['user_name']) ?><span class="cell-sub"><?= e($n['user_email']) ?></span></td>
        <td><?= e($n['course_title']) ?></td>
        <td><?= $enrChip((string) $n['status']) ?></td>
        <td><div class="progress-row"><div class="progress"><span style="width:<?= (int) $n['progress'] ?>%"></span></div><small><?= (int) $n['progress'] ?> %</small></div></td>
        <td><?= e(substr((string) $n['enrolled_at'], 0, 10)) ?></td>
        <td class="r">
          <a class="act" href="<?= e(url('admin-training&edit_enr=' . (int) $n['id'])) ?>#enrollments">Modifier</a>
          <form class="inline-form" method="post" action="<?= e($page) ?>" data-confirm="Supprimer l’inscription de <?= e($n['user_name']) ?> ?"><?= csrfField() ?>
            <input type="hidden" name="action" value="enr_delete"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
            <button class="act del link-btn" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$enrollments): ?><tr><td colspan="7">Aucune inscription pour le moment.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
</section>
<script src="<?= asset('js/training.js') ?>"></script>
