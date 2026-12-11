<?php
/** Éléments d'affichage communs du module Formations (Front et Back Office) : étoiles, pastilles, carte de formation, vidéo. */

function trStars(float $avg): string {
    $full = (int) round($avg);
    return '<span class="tr-stars" aria-hidden="true">' . str_repeat('★', $full) . str_repeat('☆', 5 - $full) . '</span>';
}

function trStatusChip(string $s): string {
    $cls = ['Publié' => 'ok', 'Brouillon' => 'off', 'Inscrit' => 'info', 'En cours' => 'info', 'Terminé' => 'ok', 'Annulé' => 'warn'][$s] ?? 'off';
    return '<span class="tr-chip ' . $cls . '">' . e($s) . '</span>';
}

function trProgress(int $p): string {
    return '<div class="progress-row"><div class="progress" role="progressbar" aria-valuenow="' . $p . '" aria-valuemin="0" aria-valuemax="100"><span style="width:' . $p . '%"></span></div><small>' . $p . ' %</small></div>';
}

/** Carte du catalogue. $enrollment = inscription de l'utilisateur à cette formation (ou null). */
function trFormationCard(array $f, ?array $enrollment = null): string {
    $left = max(0, (int) $f['capacity'] - (int) $f['seats_taken']);
    $h = '<article class="tr-card" data-formation="' . (int) $f['id'] . '">';
    $h .= '<div class="tr-card-badges"><span class="tr-chip info">' . e($f['level']) . '</span>';
    if ($enrollment && $enrollment['status'] !== 'Annulé') $h .= trStatusChip($enrollment['status']);
    elseif ($left === 0) $h .= '<span class="tr-chip warn">Complet</span>';
    $h .= '</div><h3><a class="tr-course-link" href="' . e(url('training-formation', ['id' => (int) $f['id']])) . '">' . e($f['title']) . '</a></h3>';
    if (!empty($f['description'])) $h .= '<p>' . e(mb_strimwidth((string) $f['description'], 0, 140, '…')) . '</p>';
    if ((int) $f['review_count'] > 0) $h .= '<div class="tr-rating">' . trStars((float) $f['average_rating']) . ' <b>' . number_format((float) $f['average_rating'], 1, ',', '') . '</b> <small>(' . (int) $f['review_count'] . ' avis)</small></div>';
    $h .= '<div class="tr-meta"><span>Formateur : <b>' . e($f['trainer_name']) . '</b></span><span><b>' . (int) $f['duration_h'] . '</b> h</span><span><b>' . (int) $f['course_count'] . '</b> cours</span>'
        . '<span class="tr-seats ' . ($left <= 3 ? 'low' : '') . '"><b>' . $left . '</b> place(s) libre(s)</span></div>';
    $h .= '<div class="tr-actions"><a class="btn btn-green" href="' . e(url('training-formation', ['id' => (int) $f['id']])) . '">Voir la formation</a></div></article>';
    return $h;
}

/** Lecteur vidéo (YouTube intégré ou fichier MP4/WebM). */
function trVideo(?string $videoUrl, string $title): string {
    $src = Course::videoSource($videoUrl);
    if (!$src) return '';
    if (parse_url($src, PHP_URL_HOST) === 'www.youtube.com')
        return '<div class="tr-video"><iframe src="' . e($src) . '?rel=0" title="Vidéo : ' . e($title) . '" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
    $type = strtolower(pathinfo((string) parse_url($src, PHP_URL_PATH), PATHINFO_EXTENSION)) === 'webm' ? 'video/webm' : 'video/mp4';
    return '<div class="tr-video"><video controls preload="metadata"><source src="' . e($src) . '" type="' . $type . '">Votre navigateur ne peut pas lire cette vidéo.</video></div>';
}

/** Bulle de message du chat privé. */
function trBubble(array $m): string {
    $farmer = (int) $m['sender_id'] === (int) $m['farmer_id'];
    return '<div class="tr-chat-bubble ' . ($farmer ? 'from-farmer' : 'from-author') . '"><strong>' . e($m['sender_name']) . '</strong><p>' . nl2br(e((string) $m['body'])) . '</p><time>' . e(date('d/m/Y H:i', strtotime((string) $m['sent_at']))) . '</time></div>';
}
