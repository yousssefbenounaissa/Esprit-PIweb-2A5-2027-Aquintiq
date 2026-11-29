<?php
/** Search results and dialogs shared by the full page and the AJAX search response. */
?>
<section id="training-fragment" aria-live="polite">
  <div id="training-results">
    <span class="tr-count"><?= count($courses) ?> formation<?= count($courses) > 1 ? 's' : '' ?></span>
    <?php if (!$courses): ?>
      <p class="tr-empty"><?= $search->hasCriteria() ? 'Aucune formation publiée ne correspond à cette recherche.' : 'Aucune formation n’est disponible pour le moment.' ?></p>
    <?php else: ?>
      <div class="tr-grid">
        <?php foreach ($courses as $position => $c):
          $courseId = (int) $c['id'];
          $left = (int) $c['capacity'] - (int) $c['seats_taken'];
          $my = $mine[$courseId] ?? null;
          $isActive = $my && $my['status'] !== 'Annulé';
          $isTrainer = $me && (int) $me['id'] === (int) $c['trainer_id'];
          $canOpen = $isActive || $isTrainer;
          $average = (float) ($c['average_rating'] ?? 0);
          $latestReview = $courseReviews[$courseId][0] ?? null;
        ?>
          <article class="tr-card <?= $canOpen ? 'tr-card-click' : '' ?>" <?= $canOpen ? 'data-detail="course-dialog-' . $courseId . '" tabindex="0" role="button" aria-label="Ouvrir le détail de ' . e($c['title']) . '"' : '' ?> data-title="<?= e(mb_strtolower($c['title'])) ?>" data-level="<?= e($c['level']) ?>">
            <div class="tr-card-badges"><?php if ($position === 0 && (int) ($c['enrollment_count'] ?? 0) > 0): ?><span class="tr-chip tr-trending">Tendance</span><?php endif; ?><span class="tr-chip info"><?= e($c['level']) ?></span></div>
            <h3><?= e($c['title']) ?></h3>
            <?php if (!empty($c['description'])): ?><p><?= e($c['description']) ?></p><?php endif; ?>
            <div class="tr-rating" aria-label="Note moyenne <?= number_format($average, 1) ?> sur 5, <?= (int) ($c['review_count'] ?? 0) ?> avis">
              <span class="tr-stars" aria-hidden="true"><?= str_repeat('★', (int) round($average)) ?><?= str_repeat('☆', 5 - (int) round($average)) ?></span>
              <strong><?= number_format($average, 1) ?>/5</strong><small>(<?= (int) ($c['review_count'] ?? 0) ?> avis)</small>
            </div>
            <?php if ($latestReview): ?><div class="tr-rating-hover"><strong><?= e($latestReview['user_name']) ?></strong> · <?= str_repeat('★', (int) $latestReview['rating']) ?><br><?= e($latestReview['comment'] ?: 'Avis sans commentaire.') ?></div><?php endif; ?>
            <div class="tr-meta"><span><?= icon('users', 16) ?> <b><?= e($c['trainer_name']) ?></b></span><span><?= (int) $c['duration_h'] ?> h</span><span class="tr-seats <?= $left <= 3 ? 'low' : '' ?>"><b><?= max($left, 0) ?></b> place<?= $left > 1 ? 's' : '' ?> restante<?= $left > 1 ? 's' : '' ?></span></div>
            <div class="tr-actions">
              <?php if ($canOpen): ?><button class="btn tr-btn-blue tr-open" type="button" data-open-course="course-dialog-<?= $courseId ?>">Ouvrir la formation</button><?php endif; ?>
              <?php if (!$me): ?>
                <a class="btn btn-ghost" href="<?= e(url('login')) ?>">Se connecter pour s’inscrire</a>
              <?php elseif ($isTrainer): ?>
                <span class="tr-chip off">Vous êtes le formateur</span>
              <?php elseif ($isActive): ?>
                <?= $enrChip((string) $my['status']) ?>
              <?php elseif ($left <= 0): ?>
                <button class="btn btn-ghost" type="button" disabled>Complet</button>
              <?php else: ?>
                <form method="post" action="<?= e($page) ?>"><?= csrfField() ?><input type="hidden" name="action" value="enroll"><input type="hidden" name="course_id" value="<?= $courseId ?>"><button class="btn btn-green" type="submit"><?= $my ? 'Se réinscrire' : 'S’inscrire' ?></button></form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div id="training-dialogs">
    <?php foreach ($detailCourses as $courseId => $c):
      $courseId = (int) $courseId;
      $my = $mine[$courseId] ?? null;
      $myReview = $myReviews[$courseId] ?? null;
      $isCourseTrainer = $me && (int) $me['id'] === (int) $c['trainer_id'];
      $average = (float) ($c['average_rating'] ?? 0);
      $videoSource = App\Models\Course::videoSource($c['video_url'] ?? null);
      $isYoutube = $videoSource && parse_url($videoSource, PHP_URL_HOST) === 'www.youtube.com';
      $safeLinks = array_filter($courseLinks[$courseId] ?? [], fn($link) => App\Models\Course::validWebUrl($link));
    ?>
      <dialog class="tr-dialog" id="course-dialog-<?= $courseId ?>" aria-labelledby="course-title-<?= $courseId ?>">
        <div class="tr-dialog-head"><div class="tr-dialog-heading"><span class="tr-chip info"><?= e($c['level']) ?></span><h2 id="course-title-<?= $courseId ?>"><?= e($c['title']) ?></h2><p><?= e($c['trainer_name']) ?> · <?= (int) $c['duration_h'] ?> heures</p></div><div class="tr-dialog-rating"><h3>Notes & avis</h3><div class="tr-review-summary"><span class="tr-review-average"><?= number_format($average, 1) ?></span><span><span class="tr-stars"><?= str_repeat('★', (int) round($average)) ?><?= str_repeat('☆', 5 - (int) round($average)) ?></span><small><?= (int) ($c['review_count'] ?? 0) ?> avis</small></span></div></div><button type="button" class="tr-dialog-close" aria-label="Fermer">×</button></div>
        <div class="tr-dialog-body"><div class="tr-dialog-layout">
          <main class="tr-dialog-main">
            <?php if ($videoSource): ?>
              <div class="tr-video"><?php if ($isYoutube): ?><iframe src="<?= e($videoSource) ?>?rel=0" title="Vidéo : <?= e($c['title']) ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="origin"></iframe><?php else: ?><video controls preload="metadata"><source src="<?= e($videoSource) ?>" type="<?= strtolower(pathinfo((string) parse_url($videoSource, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'webm' ? 'video/webm' : 'video/mp4' ?>">Votre navigateur ne peut pas lire cette vidéo.</video><?php endif; ?></div>
              <?php if ($isYoutube): ?><a class="tr-video-link" href="<?= e($videoSource) ?>" target="_blank" rel="noopener noreferrer">La vidéo ne se lance pas ? Ouvrir sur YouTube ↗</a><?php endif; ?>
            <?php endif; ?>
            <section class="tr-article"><h3>Article de la formation</h3><?php if (!empty($c['article'])): ?><div class="tr-article-text"><?= nl2br(e($c['article'])) ?></div><?php else: ?><p><?= e($c['description'] ?: 'Le contenu détaillé sera bientôt disponible.') ?></p><?php endif; ?></section>
            <?php if ($safeLinks): ?><section class="tr-resources"><h3>Pour aller plus loin</h3><ul><?php foreach ($safeLinks as $link): ?><li><a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer"><?= e(parse_url($link, PHP_URL_HOST) ?: $link) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
          </main>
          <aside class="tr-dialog-sidebar">
            <section class="tr-reviews"><h3>Avis détaillés</h3>
              <?php if (!empty($courseReviews[$courseId])): foreach ($courseReviews[$courseId] as $r): ?><article class="tr-review"><div><strong><?= e($r['user_name']) ?></strong><span class="tr-stars"><?= str_repeat('★', (int) $r['rating']) ?><?= str_repeat('☆', 5 - (int) $r['rating']) ?></span></div><?php if (!empty($r['comment'])): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?></article><?php endforeach; else: ?><p class="note">Pas encore d’avis. Partagez votre expérience après votre inscription.</p><?php endif; ?>
              <?php if ($me && $my && $my['status'] !== 'Annulé'): ?><form class="tr-review-form" method="post" action="<?= e($page) ?>"><?= csrfField() ?><input type="hidden" name="action" value="review_save"><input type="hidden" name="course_id" value="<?= $courseId ?>"><fieldset class="tr-star-picker"><legend><?= $myReview ? 'Votre note' : 'Donnez votre note' ?></legend><?php for ($star = 1; $star <= 5; $star++): ?><input type="radio" id="rating-<?= $courseId ?>-<?= $star ?>" name="rating" value="<?= $star ?>" required <?= (int) ($myReview['rating'] ?? 5) === $star ? 'checked' : '' ?>><label for="rating-<?= $courseId ?>-<?= $star ?>" aria-label="<?= $star ?> étoiles" title="<?= $star ?> étoile<?= $star > 1 ? 's' : '' ?>">★</label><?php endfor; ?></fieldset><label for="review-<?= $courseId ?>">Votre avis (facultatif)</label><textarea id="review-<?= $courseId ?>" name="comment" maxlength="1000" placeholder="Votre retour sur cette formation…"><?= e($myReview['comment'] ?? '') ?></textarea><button class="btn btn-green" type="submit"><?= $myReview ? 'Mettre à jour' : 'Publier mon avis' ?></button></form><?php elseif (!$me): ?><p class="note">Connectez-vous et inscrivez-vous pour publier un avis.</p><?php elseif (!$my || $my['status'] === 'Annulé'): ?><p class="note">Inscrivez-vous à cette formation pour la noter.</p><?php endif; ?>
            </section>
            <?php if ($isCourseTrainer): ?>
              <section class="tr-course-chat"><h3>Questions des apprenants</h3>
                <?php if (!empty($trainerThreads[$courseId])): foreach ($trainerThreads[$courseId] as $thread): ?>
                  <details class="tr-chat-thread" <?= count($trainerThreads[$courseId]) === 1 ? 'open' : '' ?>><summary><strong><?= e($thread['farmer_name']) ?></strong><?php if ((int) $thread['unread_count'] > 0): ?><span class="tr-chat-unread"><?= (int) $thread['unread_count'] ?> nouvelle<?= $thread['unread_count'] > 1 ? 's' : '' ?></span><?php endif; ?></summary>
                    <div class="tr-chat-messages"><?php foreach ($thread['messages'] as $message): ?><article class="tr-chat-bubble <?= (int) $message['sender_id'] === (int) $thread['farmer_id'] ? 'from-farmer' : 'from-author' ?>"><strong><?= e($message['sender_name']) ?></strong><p><?= nl2br(e($message['body'])) ?></p><time><?= e(substr((string) $message['sent_at'], 0, 16)) ?></time></article><?php endforeach; ?></div>
                    <form class="tr-chat-form" method="post" action="<?= e($page) ?>"><?= csrfField() ?><input type="hidden" name="action" value="question_reply"><input type="hidden" name="course_id" value="<?= $courseId ?>"><input type="hidden" name="farmer_id" value="<?= (int) $thread['farmer_id'] ?>"><label for="reply-<?= $courseId ?>-<?= (int) $thread['farmer_id'] ?>">Votre réponse</label><textarea id="reply-<?= $courseId ?>-<?= (int) $thread['farmer_id'] ?>" name="body" maxlength="2000" required placeholder="Répondre à l’apprenant…"></textarea><button class="btn btn-green" type="submit">Envoyer la réponse</button></form>
                  </details>
                <?php endforeach; else: ?><p class="note">Aucune question pour cette formation pour le moment.</p><?php endif; ?>
              </section>
            <?php elseif ($me && $my && $my['status'] !== 'Annulé' && ($me['role'] ?? '') === 'Agriculteur'): ?>
              <section class="tr-course-chat"><h3>Questions au formateur</h3>
                <div class="tr-chat-messages"><?php foreach (($questionThreads[$courseId] ?? []) as $message): ?><article class="tr-chat-bubble <?= (int) $message['sender_id'] === (int) $me['id'] ? 'from-farmer' : 'from-author' ?>"><strong><?= e($message['sender_name']) ?></strong><p><?= nl2br(e($message['body'])) ?></p><time><?= e(substr((string) $message['sent_at'], 0, 16)) ?></time></article><?php endforeach; ?><?php if (empty($questionThreads[$courseId])): ?><p class="note">Posez une question au formateur de cette formation.</p><?php endif; ?></div>
                <form class="tr-chat-form" method="post" action="<?= e($page) ?>"><?= csrfField() ?><input type="hidden" name="action" value="question_send"><input type="hidden" name="course_id" value="<?= $courseId ?>"><label for="question-<?= $courseId ?>">Votre question</label><textarea id="question-<?= $courseId ?>" name="body" maxlength="2000" required placeholder="Écrivez votre question…"></textarea><button class="btn btn-green" type="submit">Envoyer</button></form>
              </section>
            <?php endif; ?>
          </aside>
        </div></div>
      </dialog>
    <?php endforeach; ?>
  </div>
</section>
