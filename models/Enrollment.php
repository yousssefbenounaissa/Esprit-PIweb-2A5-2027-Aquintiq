<?php
/** Entité « Enrollment » : l'inscription d'un utilisateur à une formation, avec statut et progression (0-100 %). Attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans les contrôleurs. */
require_once __DIR__ . '/Model.php';
class Enrollment extends Model {
    public const STATUSES = ['Inscrit', 'En cours', 'Terminé', 'Annulé'];
    private int $id = 0;
    private int $courseId;
    private int $userId;
    private string $status;
    private int $progress;
    private ?string $completedCourses;

    public function __construct(int $courseId, int $userId, string $status, int $progress, ?string $completedCourses) {
        $this->courseId = $courseId;
        $this->userId = $userId;
        $this->status = $status;
        $this->progress = $progress;
        $this->completedCourses = $completedCourses;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getCourseId(): int { return $this->courseId; }
    public function getUserId(): int { return $this->userId; }
    public function getStatus(): string { return $this->status; }
    public function getProgress(): int { return $this->progress; }
    public function getCompletedCourses(): ?string { return $this->completedCourses; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setCourseId(int $courseId): void { $this->courseId = $courseId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setProgress(int $progress): void { $this->progress = $progress; }
    public function setCompletedCourses(?string $completedCourses): void { $this->completedCourses = $completedCourses; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['course_id'] ?? 0), (int) ($row['user_id'] ?? 0), (string) ($row['status'] ?? ''), (int) ($row['progress'] ?? 0), isset($row['completed_courses']) && $row['completed_courses'] !== '' ? (string) $row['completed_courses'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
