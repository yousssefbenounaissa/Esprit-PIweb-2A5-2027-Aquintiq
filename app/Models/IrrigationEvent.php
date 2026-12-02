<?php
/** Entité « IrrigationEvent » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/IrrigationEventController.php. */
require_once __DIR__ . '/Model.php';
class IrrigationEvent extends Model {
    private int $id = 0;
    private int $pumpId;
    private ?int $plotId;
    private string $startedAt;
    private ?int $durationMin;
    private ?int $volumeL;
    private string $triggerType;

    public function __construct(int $pumpId, ?int $plotId, string $startedAt, ?int $durationMin, ?int $volumeL, string $triggerType) {
        $this->pumpId = $pumpId;
        $this->plotId = $plotId;
        $this->startedAt = $startedAt;
        $this->durationMin = $durationMin;
        $this->volumeL = $volumeL;
        $this->triggerType = $triggerType;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getPumpId(): int { return $this->pumpId; }
    public function getPlotId(): ?int { return $this->plotId; }
    public function getStartedAt(): string { return $this->startedAt; }
    public function getDurationMin(): ?int { return $this->durationMin; }
    public function getVolumeL(): ?int { return $this->volumeL; }
    public function getTriggerType(): string { return $this->triggerType; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setPumpId(int $pumpId): void { $this->pumpId = $pumpId; }
    public function setPlotId(?int $plotId): void { $this->plotId = $plotId; }
    public function setStartedAt(string $startedAt): void { $this->startedAt = $startedAt; }
    public function setDurationMin(?int $durationMin): void { $this->durationMin = $durationMin; }
    public function setVolumeL(?int $volumeL): void { $this->volumeL = $volumeL; }
    public function setTriggerType(string $triggerType): void { $this->triggerType = $triggerType; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['pump_id'] ?? 0), isset($row['plot_id']) ? (int) $row['plot_id'] : null, (string) ($row['started_at'] ?? ''), isset($row['duration_min']) ? (int) $row['duration_min'] : null, isset($row['volume_l']) ? (int) $row['volume_l'] : null, (string) ($row['trigger_type'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
