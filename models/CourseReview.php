<?php
/** Entité « CourseReview » : l'avis (note de 1 à 5 et commentaire) d'un apprenant sur une formation. Attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans les contrôleurs. */
require_once __DIR__ . '/Model.php';
class CourseReview extends Model {
    private int $id = 0;
    private int $courseId;
    private int $userId;
    private int $rating;
    private ?string $comment;

    public function __construct(int $courseId, int $userId, int $rating, ?string $comment) {
        $this->courseId = $courseId;
        $this->userId = $userId;
        $this->rating = $rating;
        $this->comment = $comment;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getCourseId(): int { return $this->courseId; }
    public function getUserId(): int { return $this->userId; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): ?string { return $this->comment; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setCourseId(int $courseId): void { $this->courseId = $courseId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setRating(int $rating): void { $this->rating = $rating; }
    public function setComment(?string $comment): void { $this->comment = $comment; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['course_id'] ?? 0), (int) ($row['user_id'] ?? 0), (int) ($row['rating'] ?? 0), isset($row['comment']) && $row['comment'] !== '' ? (string) $row['comment'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
