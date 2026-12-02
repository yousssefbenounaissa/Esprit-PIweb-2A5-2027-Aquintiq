<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Course.php';

/** Accès à la table `course` (PDO, requêtes préparées). Les erreurs PDO remontent à la page, qui affiche un message. */
class CourseController extends Controller {

    public function addCourse(Course $course): int {
        $sql = "INSERT INTO `course` (`trainer_id`, `title`, `level`, `duration_h`) VALUES (:trainer_id, :title, :level, :duration_h)";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'trainer_id' => $course->getTrainerId(),
            'title' => $course->getTitle(),
            'level' => $course->getLevel(),
            'duration_h' => $course->getDurationH()
        ]);
        return (int) $db->lastInsertId();
    }

    public function getAllCourses(): array {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM `course` ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCourseById(int $id): ?array {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM `course` WHERE id = :id");
        $query->execute(['id' => $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateCourse(Course $course, int $id): void {
        $sql = "UPDATE `course` SET `trainer_id` = :trainer_id, `title` = :title, `level` = :level, `duration_h` = :duration_h WHERE id = :id";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute([
            'id' => $id,
            'trainer_id' => $course->getTrainerId(),
            'title' => $course->getTitle(),
            'level' => $course->getLevel(),
            'duration_h' => $course->getDurationH()
        ]);
    }

    public function deleteCourse(int $id): void {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM `course` WHERE id = :id");
        $query->execute(['id' => $id]);
    }
}
