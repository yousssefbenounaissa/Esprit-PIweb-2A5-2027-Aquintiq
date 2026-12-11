<?php
// Suppression (POST + CSRF) d'une formation, d'un cours, d'une inscription ou d'un avis.
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../controllers/FormationController.php';
require_once __DIR__ . '/../../controllers/CourseController.php';
require_once __DIR__ . '/../../controllers/EnrollmentController.php';
require_once __DIR__ . '/../../controllers/CourseReviewController.php';

requireRole('Administrateur');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid()) {
        flash('err', 'Session expirée, veuillez réessayer.');
    } else {
        $type = (string) ($_POST['type'] ?? ''); $id = (int) ($_POST['id'] ?? 0);
        try {
            switch ($type) {
                case 'formation':
                    $c = new FormationController(); $f = $c->getFormationById($id);
                    if (!$f) flash('err', 'Formation introuvable.');
                    elseif ($msg = $c->deleteError($id)) flash('err', $msg);
                    else {
                        $cc = new CourseController();
                        foreach ($cc->getCoursesByFormationIds([$id])[$id] ?? [] as $co) $cc->deleteVideo($co['video_url'] ?? null);
                        $c->deleteFormation($id); flash('ok', 'Formation « ' . $f['title'] . ' » supprimée.');
                    }
                    break;
                case 'lesson':
                    $cc = new CourseController(); $co = $cc->getCourseById($id);
                    if (!$co) flash('err', 'Cours introuvable.');
                    else { $cc->deleteCourseAndRecalc($id, (int) $co['formation_id']); $cc->deleteVideo($co['video_url'] ?? null); flash('ok', 'Cours « ' . $co['title'] . ' » supprimé.'); }
                    break;
                case 'enrollment':
                    $ec = new EnrollmentController();
                    if (!$ec->getEnrollmentById($id)) flash('err', 'Inscription introuvable.');
                    else { $ec->deleteEnrollment($id); flash('ok', 'Inscription supprimée.'); }
                    break;
                case 'review':
                    $rc = new CourseReviewController();
                    if (!$rc->getReviewById($id)) flash('err', 'Avis introuvable.');
                    else { $rc->deleteReview($id); flash('ok', 'Avis supprimé.'); }
                    break;
                default: flash('err', 'Élément inconnu.');
            }
        } catch (PDOException $e) { flash('err', 'Suppression impossible (base de données).'); }
    }
}
redirect('admin-training');
