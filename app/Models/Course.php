<?php
/** Entité « Course » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/CourseController.php. */
require_once __DIR__ . '/Model.php';
class Course extends Model {
    private int $id = 0;
    private int $trainerId;
    private string $title;
    private string $level;
    private ?int $durationH;

    public function __construct(int $trainerId, string $title, string $level, ?int $durationH) {
        $this->trainerId = $trainerId;
        $this->title = $title;
        $this->level = $level;
        $this->durationH = $durationH;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getTrainerId(): int { return $this->trainerId; }
    public function getTitle(): string { return $this->title; }
    public function getLevel(): string { return $this->level; }
    public function getDurationH(): ?int { return $this->durationH; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setTrainerId(int $trainerId): void { $this->trainerId = $trainerId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setLevel(string $level): void { $this->level = $level; }
    public function setDurationH(?int $durationH): void { $this->durationH = $durationH; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['trainer_id'] ?? 0), (string) ($row['title'] ?? ''), (string) ($row['level'] ?? ''), isset($row['duration_h']) ? (int) $row['duration_h'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
