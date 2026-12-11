<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Enrollment.php';
require_once __DIR__ . '/FormationController.php';
require_once __DIR__ . '/UserController.php';

/** Accès à la table `enrollment` (PDO, requêtes préparées) + règles métier : inscription, annulation, progression, places. */
class EnrollmentController extends Controller {

    public function addEnrollment(Enrollment $en): int {
        $sql = "INSERT INTO `enrollment` (`course_id`, `user_id`, `status`, `progress`, `completed_courses`) VALUES (:course_id, :user_id, :status, :progress, :completed_courses)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($this->params($en));
        return (int) $db->lastInsertId();
    }

    public function updateEnrollment(Enrollment $en, int $id): void {
        $sql = "UPDATE `enrollment` SET `course_id` = :course_id, `user_id` = :user_id, `status` = :status, `progress` = :progress, `completed_courses` = :completed_courses WHERE id = :id";
        $query = config::getConnexion()->prepare($sql);
        $query->execute($this->params($en) + ['id' => $id]);
    }

    public function deleteEnrollment(int $id): void {
        $query = config::getConnexion()->prepare("DELETE FROM `enrollment` WHERE id = :id");
        $query->execute(['id' => $id]);
    }

    private function params(Enrollment $en): array {
        return ['course_id' => $en->getCourseId(), 'user_id' => $en->getUserId(), 'status' => $en->getStatus(), 'progress' => $en->getProgress(), 'completed_courses' => $en->getCompletedCourses()];
    }

    public function getEnrollmentById(int $id): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `enrollment` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findFor(int $formationId, int $userId): ?array {
        $query = config::getConnexion()->prepare("SELECT * FROM `enrollment` WHERE course_id = ? AND user_id = ?");
        $query->execute([$formationId, $userId]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Toutes les inscriptions avec formation et apprenant (Back Office). */
    public function getAllDetailed(): array {
        return config::getConnexion()->query("SELECT e.*, f.title AS course_title, u.name AS user_name, u.email AS user_email
            FROM `enrollment` e JOIN `formation` f ON f.id = e.course_id JOIN `user` u ON u.id = e.user_id ORDER BY e.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Inscriptions d'un utilisateur, indexées par identifiant de formation. */
    public function getByUser(int $userId): array {
        $query = config::getConnexion()->prepare("SELECT e.*, f.title AS course_title, f.level AS course_level, f.duration_h AS course_duration
            FROM `enrollment` e JOIN `formation` f ON f.id = e.course_id WHERE e.user_id = ? ORDER BY e.enrolled_at DESC, e.id DESC");
        $query->execute([$userId]);
        return array_column($query->fetchAll(PDO::FETCH_ASSOC), null, 'course_id');
    }

    // ---------- Règles de l'apprenant ----------
    /** Inscrire $userId à la formation. Renvoie [succès, message]. I1 une inscription par formation, I2 pas le formateur, I3 pas si complète, C6 pas si Brouillon. */
    public function enroll(array $formation, int $userId): array {
        if ($formation['status'] !== 'Publié') return [false, 'Cette formation n’est pas ouverte aux inscriptions.'];
        if ((int) $formation['trainer_id'] === $userId) return [false, 'Le formateur ne peut pas s’inscrire à sa propre formation.'];
        $old = $this->findFor((int) $formation['id'], $userId);
        if ($old && $old['status'] !== 'Annulé') return [false, 'Vous êtes déjà inscrit à cette formation.'];
        if ($msg = (new FormationController())->seatError($formation, $old ? (int) $old['id'] : 0)) return [false, $msg];
        $en = new Enrollment((int) $formation['id'], $userId, 'Inscrit', 0, null);
        if ($old) { $this->updateEnrollment($en, (int) $old['id']); $db = config::getConnexion(); $db->prepare("UPDATE `enrollment` SET enrolled_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $old['id']]); }
        else $this->addEnrollment($en);
        return [true, 'Inscription confirmée : ' . $formation['title'] . '.'];
    }

    /** I5 : l'apprenant annule sa propre inscription, sauf si elle est « Terminé ». Renvoie [succès, message]. */
    public function cancel(int $enrollmentId, int $userId): array {
        $en = $this->getEnrollmentById($enrollmentId);
        if (!$en || (int) $en['user_id'] !== $userId) return [false, 'Inscription introuvable.'];
        if ($en['status'] === 'Terminé') return [false, 'Une formation terminée ne peut pas être annulée.'];
        if ($en['status'] === 'Annulé') return [false, 'Cette inscription est déjà annulée.'];
        config::getConnexion()->prepare("UPDATE `enrollment` SET status = 'Annulé' WHERE id = ?")->execute([$enrollmentId]);
        return [true, 'Inscription annulée.'];
    }

    /** Valide un cours une seule fois ; progression = round(100 × cours terminés / cours de la formation). Renvoie [succès, message]. */
    public function completeLesson(int $userId, int $formationId, int $courseId): array {
        $en = $this->findFor($formationId, $userId);
        $db = config::getConnexion();
        $q = $db->prepare("SELECT id FROM `course` WHERE formation_id = ?"); $q->execute([$formationId]);
        $valid = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        if (!$en || $en['status'] === 'Annulé' || !in_array($courseId, $valid, true)) return [false, 'Inscription active requise pour ouvrir ce cours.'];
        $done = json_decode((string) ($en['completed_courses'] ?? ''), true);
        $done = array_values(array_unique(array_map('intval', is_array($done) ? $done : [])));
        if (!in_array($courseId, $done, true)) $done[] = $courseId;
        $done = array_values(array_intersect($done, $valid));
        $progress = min(100, (int) round(100 * count($done) / max(1, count($valid))));
        $status = $progress >= 100 ? 'Terminé' : ($progress > 0 ? 'En cours' : 'Inscrit');
        $db->prepare("UPDATE `enrollment` SET progress = ?, status = ?, completed_courses = ? WHERE id = ?")->execute([$progress, $status, json_encode($done), $en['id']]);
        return [true, 'Cours ouvert. Progression : ' . $progress . ' %.'];
    }

    /** Identifiants des cours terminés par l'inscription (liste JSON). */
    public static function completedIds(?array $enrollment): array {
        $ids = json_decode((string) ($enrollment['completed_courses'] ?? ''), true);
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    // ---------- Back Office ----------
    public function cleanInput(array $post): array {
        $g = fn(string $k) => trim((string) ($post[$k] ?? ''));
        return ['course_id' => $g('course_id'), 'user_id' => $g('user_id'), 'status' => $g('status'), 'progress' => $g('progress')];
    }

    /** Validation d'une inscription saisie par l'administrateur. I4 : 100 % ⇒ Terminé ; Terminé exige 100 % ; Inscrit avec progression > 0 ⇒ En cours. Renvoie [erreurs, saisie corrigée]. */
    public function validate(array $d, int $id = 0): array {
        $e = [];
        $progress = FormationController::intIn($d['progress'], 0, 100);
        $formation = ctype_digit($d['course_id']) ? (new FormationController())->getFormationById((int) $d['course_id']) : null;
        $user = ctype_digit($d['user_id']) ? (new UserController())->getUserById((int) $d['user_id']) : null;
        $current = $id > 0 ? $this->getEnrollmentById($id) : null;
        if ($id > 0 && !$current) $e['course_id'] = 'Inscription introuvable.';
        if (!$formation && !isset($e['course_id'])) $e['course_id'] = 'Formation invalide.';
        if (!$user) $e['user_id'] = 'Utilisateur invalide.';
        if (!in_array($d['status'], Enrollment::STATUSES, true)) $e['status'] = 'Statut invalide.';
        if ($progress === null) $e['progress'] = 'Progression : un entier entre 0 et 100.';
        if ($formation && $user) {
            if ((int) $formation['trainer_id'] === (int) $user['id']) $e['user_id'] = 'Le formateur ne peut pas s’inscrire à sa propre formation.';
            $dup = $this->findFor((int) $formation['id'], (int) $user['id']);
            if ($dup && (int) $dup['id'] !== $id) $e['user_id'] = 'Cet utilisateur est déjà inscrit à cette formation.';
        }
        if (!isset($e['status']) && !isset($e['progress'])) {
            if ($d['status'] === 'Terminé' && $progress < 100) $e['progress'] = 'Une formation « Terminé » doit être à 100 %.';
            elseif ($progress === 100 && $d['status'] !== 'Annulé') $d['status'] = 'Terminé';
            elseif ($d['status'] === 'Inscrit' && $progress > 0) $d['status'] = 'En cours';
        }
        if (!$e && $formation && $d['status'] !== 'Annulé') {   // l'inscription occupera une place
            $becomesActive = !$current || $current['status'] === 'Annulé' || (int) $current['course_id'] !== (int) $formation['id'];
            if ($becomesActive && $formation['status'] !== 'Publié') $e['course_id'] = 'Cette formation est en « Brouillon » : aucune nouvelle inscription.';
            elseif ($msg = (new FormationController())->seatError($formation, $id)) $e['course_id'] = $msg;
        }
        return [$e, $d];
    }

    public function makeEnrollment(array $d, ?array $current = null): Enrollment {
        $completed = $current && (int) $current['course_id'] === (int) $d['course_id'] ? ($current['completed_courses'] ?? null) : null;
        return new Enrollment((int) $d['course_id'], (int) $d['user_id'], $d['status'], (int) $d['progress'], $completed);
    }
}
