<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Enrollment.php';

/** Accès à la table `enrollment` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class EnrollmentController extends Controller {

    public function addEnrollment(Enrollment $enrollment): int {
        $sql = "INSERT INTO `enrollment` (`course_id`, `user_id`, `status`) VALUES (:course_id, :user_id, :status)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'course_id' => $enrollment->getCourseId(),
            'user_id' => $enrollment->getUserId(),
            'status' => $enrollment->getStatus()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllEnrollments(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `enrollment` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEnrollmentById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `enrollment` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateEnrollment(Enrollment $enrollment, int $id): void {
        $sql = "UPDATE `enrollment` SET `course_id` = :course_id, `user_id` = :user_id, `status` = :status WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'course_id' => $enrollment->getCourseId(),
            'user_id' => $enrollment->getUserId(),
            'status' => $enrollment->getStatus()
        ]);
    }

    public function deleteEnrollment(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `enrollment` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
