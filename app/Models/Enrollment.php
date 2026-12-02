<?php
/** Entité « Enrollment » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/EnrollmentController.php. */
require_once __DIR__ . '/Model.php';
class Enrollment extends Model {
    private int $id = 0;
    private int $courseId;
    private int $userId;
    private string $status;

    public function __construct(int $courseId, int $userId, string $status) {
        $this->courseId = $courseId;
        $this->userId = $userId;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getCourseId(): int { return $this->courseId; }
    public function getUserId(): int { return $this->userId; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setCourseId(int $courseId): void { $this->courseId = $courseId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['course_id'] ?? 0), (int) ($row['user_id'] ?? 0), (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
