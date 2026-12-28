<?php
/** Entité « IrrigationZone » : une zone arrosée (souvent une parcelle d'une ferme) avec ses seuils d'humidité. Aucun SQL ici : il est dans controllers/IrrigationZoneController.php. */
require_once __DIR__ . '/Model.php';
class IrrigationZone extends Model {
    private int $id = 0;
    private int $farmId;
    private ?int $plotId;
    private ?int $cropId;
    private string $name;
    private float $areaM2;
    private int $minMoisture;
    private int $targetMoisture;
    private int $maxMoisture;
    private int $maxDurationMin;
    private int $soilMoisture;

    public function __construct(int $farmId, ?int $plotId, ?int $cropId, string $name, float $areaM2, int $minMoisture, int $targetMoisture, int $maxMoisture, int $maxDurationMin, int $soilMoisture) {
        $this->farmId = $farmId; $this->plotId = $plotId; $this->cropId = $cropId; $this->name = $name; $this->areaM2 = $areaM2;
        $this->minMoisture = $minMoisture; $this->targetMoisture = $targetMoisture; $this->maxMoisture = $maxMoisture;
        $this->maxDurationMin = $maxDurationMin; $this->soilMoisture = $soilMoisture;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getFarmId(): int { return $this->farmId; }
    public function getPlotId(): ?int { return $this->plotId; }
    public function getCropId(): ?int { return $this->cropId; }
    public function getName(): string { return $this->name; }
    public function getAreaM2(): float { return $this->areaM2; }
    public function getMinMoisture(): int { return $this->minMoisture; }
    public function getTargetMoisture(): int { return $this->targetMoisture; }
    public function getMaxMoisture(): int { return $this->maxMoisture; }
    public function getMaxDurationMin(): int { return $this->maxDurationMin; }
    public function getSoilMoisture(): int { return $this->soilMoisture; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFarmId(int $farmId): void { $this->farmId = $farmId; }
    public function setPlotId(?int $plotId): void { $this->plotId = $plotId; }
    public function setCropId(?int $cropId): void { $this->cropId = $cropId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setAreaM2(float $areaM2): void { $this->areaM2 = $areaM2; }
    public function setMinMoisture(int $v): void { $this->minMoisture = $v; }
    public function setTargetMoisture(int $v): void { $this->targetMoisture = $v; }
    public function setMaxMoisture(int $v): void { $this->maxMoisture = $v; }
    public function setMaxDurationMin(int $v): void { $this->maxDurationMin = $v; }
    public function setSoilMoisture(int $v): void { $this->soilMoisture = $v; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['farm_id'] ?? 0), isset($row['plot_id']) && $row['plot_id'] !== '' ? (int) $row['plot_id'] : null, isset($row['crop_id']) && $row['crop_id'] !== '' ? (int) $row['crop_id'] : null,
            (string) ($row['name'] ?? ''), (float) ($row['area_m2'] ?? 0), (int) ($row['min_moisture'] ?? 40), (int) ($row['target_moisture'] ?? 60), (int) ($row['max_moisture'] ?? 80),
            (int) ($row['max_duration_min'] ?? 60), (int) ($row['soil_moisture'] ?? 50));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
