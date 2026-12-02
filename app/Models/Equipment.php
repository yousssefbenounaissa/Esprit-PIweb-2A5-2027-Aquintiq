<?php
/** Entité « Equipment » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/EquipmentController.php. */
require_once __DIR__ . '/Model.php';
class Equipment extends Model {
    private int $id = 0;
    private int $ownerId;
    private string $name;
    private ?string $type;
    private ?float $dailyRateDt;
    private string $status;

    public function __construct(int $ownerId, string $name, ?string $type, ?float $dailyRateDt, string $status) {
        $this->ownerId = $ownerId;
        $this->name = $name;
        $this->type = $type;
        $this->dailyRateDt = $dailyRateDt;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getOwnerId(): int { return $this->ownerId; }
    public function getName(): string { return $this->name; }
    public function getType(): ?string { return $this->type; }
    public function getDailyRateDt(): ?float { return $this->dailyRateDt; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setOwnerId(int $ownerId): void { $this->ownerId = $ownerId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setType(?string $type): void { $this->type = $type; }
    public function setDailyRateDt(?float $dailyRateDt): void { $this->dailyRateDt = $dailyRateDt; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['owner_id'] ?? 0), (string) ($row['name'] ?? ''), isset($row['type']) ? (string) $row['type'] : null, isset($row['daily_rate_dt']) ? (float) $row['daily_rate_dt'] : null, (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
