<?php
/** Entité « Equipment » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans controllers/EquipmentController.php. */
require_once __DIR__ . '/Model.php';
class Equipment extends Model {
    public const TYPES = ['Tracteur', 'Irrigation', 'Traitement', 'Labour', 'Récolte', 'Transport', 'Autre'];
    public const STATUSES = ['Disponible', 'Loué', 'Maintenance'];
    public const MAX_RATE = 5000;   // prix maximum par jour (DT)

    private int $id = 0;
    private int $ownerId;
    private string $name;
    private ?string $type;
    private ?float $dailyRateDt;
    private string $status;
    private ?string $photo;

    public function __construct(int $ownerId, string $name, ?string $type, ?float $dailyRateDt, string $status, ?string $photo = null) {
        $this->ownerId = $ownerId;
        $this->name = $name;
        $this->type = $type;
        $this->dailyRateDt = $dailyRateDt;
        $this->status = $status;
        $this->photo = $photo;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getOwnerId(): int { return $this->ownerId; }
    public function getName(): string { return $this->name; }
    public function getType(): ?string { return $this->type; }
    public function getDailyRateDt(): ?float { return $this->dailyRateDt; }
    public function getStatus(): string { return $this->status; }
    public function getPhoto(): ?string { return $this->photo; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setOwnerId(int $ownerId): void { $this->ownerId = $ownerId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setType(?string $type): void { $this->type = $type; }
    public function setDailyRateDt(?float $dailyRateDt): void { $this->dailyRateDt = $dailyRateDt; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setPhoto(?string $photo): void { $this->photo = $photo; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['owner_id'] ?? 0), (string) ($row['name'] ?? ''), isset($row['type']) ? (string) $row['type'] : null, isset($row['daily_rate_dt']) ? (float) $row['daily_rate_dt'] : null, (string) ($row['status'] ?? ''), isset($row['photo']) ? (string) $row['photo'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
