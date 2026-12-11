<?php
/** Entité « Formation » : une formation animée par un formateur ; elle contient plusieurs cours. Attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans les contrôleurs. */
require_once __DIR__ . '/Model.php';
class Formation extends Model {
    public const LEVELS = ['Débutant', 'Intermédiaire', 'Avancé'];
    public const STATUSES = ['Publié', 'Brouillon'];
    public const TRAINER_ROLES = ['Technicien', 'Administrateur'];   // rôles autorisés à être formateur
    private int $id = 0;
    private int $trainerId;
    private string $title;
    private ?string $description;
    private string $level;
    private int $durationH;
    private int $capacity;
    private string $status;

    public function __construct(int $trainerId, string $title, ?string $description, string $level, int $durationH, int $capacity, string $status) {
        $this->trainerId = $trainerId;
        $this->title = $title;
        $this->description = $description;
        $this->level = $level;
        $this->durationH = $durationH;
        $this->capacity = $capacity;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getTrainerId(): int { return $this->trainerId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getLevel(): string { return $this->level; }
    public function getDurationH(): int { return $this->durationH; }
    public function getCapacity(): int { return $this->capacity; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setTrainerId(int $trainerId): void { $this->trainerId = $trainerId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setLevel(string $level): void { $this->level = $level; }
    public function setDurationH(int $durationH): void { $this->durationH = $durationH; }
    public function setCapacity(int $capacity): void { $this->capacity = $capacity; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['trainer_id'] ?? 0), (string) ($row['title'] ?? ''), isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null, (string) ($row['level'] ?? ''), (int) ($row['duration_h'] ?? 0), (int) ($row['capacity'] ?? 0), (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
