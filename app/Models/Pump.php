<?php
/** Entité « Pump » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/PumpController.php. */
require_once __DIR__ . '/Model.php';
class Pump extends Model {
    private int $id = 0;
    private int $farmId;
    private ?string $model;
    private ?int $powerW;
    private string $mode;
    private string $status;

    public function __construct(int $farmId, ?string $model, ?int $powerW, string $mode, string $status) {
        $this->farmId = $farmId;
        $this->model = $model;
        $this->powerW = $powerW;
        $this->mode = $mode;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getFarmId(): int { return $this->farmId; }
    public function getModel(): ?string { return $this->model; }
    public function getPowerW(): ?int { return $this->powerW; }
    public function getMode(): string { return $this->mode; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFarmId(int $farmId): void { $this->farmId = $farmId; }
    public function setModel(?string $model): void { $this->model = $model; }
    public function setPowerW(?int $powerW): void { $this->powerW = $powerW; }
    public function setMode(string $mode): void { $this->mode = $mode; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['farm_id'] ?? 0), isset($row['model']) ? (string) $row['model'] : null, isset($row['power_w']) ? (int) $row['power_w'] : null, (string) ($row['mode'] ?? ''), (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
