<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/CourseReview.php';
require_once __DIR__ . '/EnrollmentController.php';
require_once __DIR__ . '/FormationController.php';

/** Accès à la table `course_review` : un apprenant inscrit note une formation une seule fois (modifiable). */
class CourseReviewController extends Controller {

    public function addReview(CourseReview $r): int {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO `course_review` (`course_id`, `user_id`, `rating`, `comment`) VALUES (:course_id, :user_id, :rating, :comment)");
        $query->execute(['course_id' => $r->getCourseId(), 'user_id' => $r->getUserId(), 'rating' => $r->getRating(), 'comment' => $r->getComment()]);
        return (int) $db->lastInsertId();
    }

    public function updateReview(CourseReview $r, int $id): void {
        $query = config::getConnexion()->prepare("UPDATE `course_review` SET `rating` = :rating, `comment` = :comment, `updated_at` = :now WHERE id = :id");
        $query->execute(['rating' => $r->getRating(), 'comment' => $r->getComment(), 'now' => date('Y-m-d H:i:s'), 'id' => $id]);
    }

    public function deleteReview(int $id): void {
        $query = config::getConnexion()->prepare("DELETE FROM `course_review` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    public function getReviewById(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `course_review` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function forUserFormation(int $userId, int $formationId): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `course_review` WHERE user_id = ? AND course_id = ?");
        $query->execute([$userId, $formationId]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAllForAdmin(): array {
        return config::getConnexion()->query("SELECT r.*, u.name AS user_name, u.email AS user_email, f.title AS course_title
            FROM `course_review` r JOIN `user` u ON u.id = r.user_id JOIN `formation` f ON f.id = r.course_id ORDER BY r.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Avis regroupés par formation (les plus récents d'abord). */
    public function getByFormationIds(array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => $i > 0)));
        if (!$ids) return [];
        $query = config::getConnexion()->prepare("SELECT r.*, u.name AS user_name FROM `course_review` r JOIN `user` u ON u.id = r.user_id WHERE r.course_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY r.created_at DESC, r.id DESC");
        $query->execute($ids);
        $out = [];
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $out[(int) $row['course_id']][] = $row;
        return $out;
    }

    /** Enregistre l'avis de $userId (création ou mise à jour). Renvoie [succès, message]. */
    public function saveFor(int $userId, int $formationId, string $ratingRaw, string $comment): array {
        $formation = (new FormationController())->getFormationById($formationId);
        $en = (new EnrollmentController())->findFor($formationId, $userId);
        if (!$formation || !$en || $en['status'] === 'Annulé') return [false, 'Inscrivez-vous à cette formation pour pouvoir la noter.'];
        $rating = FormationController::intIn(trim($ratingRaw), 1, 5);
        $comment = trim($comment);
        if ($rating === null || mb_strlen($comment) > 1000) return [false, 'Choisissez une note entre 1 et 5 étoiles et limitez le commentaire à 1000 caractères.'];
        $review = new CourseReview($formationId, $userId, $rating, $comment !== '' ? $comment : null);
        $old = $this->forUserFormation($userId, $formationId);
        if ($old) $this->updateReview($review, (int) $old['id']); else $this->addReview($review);
        return [true, 'Votre avis a été enregistré. Merci !'];
    }
}
