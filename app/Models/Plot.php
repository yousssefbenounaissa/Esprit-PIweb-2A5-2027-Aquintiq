<?php
/** Entité « Plot » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/PlotController.php. */
require_once __DIR__ . '/Model.php';
class Plot extends Model {
    public const SOIL_TYPES = ['Argileux', 'Sableux', 'Limoneux', 'Calcaire', 'Mixte'];
    public const IRRIGATION_TYPES = ['Goutte-à-goutte', 'Aspersion', 'Gravitaire', 'Manuel'];

    private int $id = 0;
    private int $farmId;
    private ?int $cropId;
    private string $label;
    private ?float $areaHa;
    private ?int $soilMoisture;
    private ?string $soilType;
    private ?string $irrigationType;
    private ?float $ph;
    private ?string $plantingDate;
    private ?string $notes;

    public function __construct(int $farmId, ?int $cropId, string $label, ?float $areaHa, ?int $soilMoisture, ?string $soilType, ?string $irrigationType, ?float $ph, ?string $plantingDate, ?string $notes) {
        $this->farmId = $farmId;
        $this->cropId = $cropId;
        $this->label = $label;
        $this->areaHa = $areaHa;
        $this->soilMoisture = $soilMoisture;
        $this->soilType = $soilType;
        $this->irrigationType = $irrigationType;
        $this->ph = $ph;
        $this->plantingDate = $plantingDate;
        $this->notes = $notes;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getFarmId(): int { return $this->farmId; }
    public function getCropId(): ?int { return $this->cropId; }
    public function getLabel(): string { return $this->label; }
    public function getAreaHa(): ?float { return $this->areaHa; }
    public function getSoilMoisture(): ?int { return $this->soilMoisture; }
    public function getSoilType(): ?string { return $this->soilType; }
    public function getIrrigationType(): ?string { return $this->irrigationType; }
    public function getPh(): ?float { return $this->ph; }
    public function getPlantingDate(): ?string { return $this->plantingDate; }
    public function getNotes(): ?string { return $this->notes; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFarmId(int $farmId): void { $this->farmId = $farmId; }
    public function setCropId(?int $cropId): void { $this->cropId = $cropId; }
    public function setLabel(string $label): void { $this->label = $label; }
    public function setAreaHa(?float $areaHa): void { $this->areaHa = $areaHa; }
    public function setSoilMoisture(?int $soilMoisture): void { $this->soilMoisture = $soilMoisture; }
    public function setSoilType(?string $soilType): void { $this->soilType = $soilType; }
    public function setIrrigationType(?string $irrigationType): void { $this->irrigationType = $irrigationType; }
    public function setPh(?float $ph): void { $this->ph = $ph; }
    public function setPlantingDate(?string $plantingDate): void { $this->plantingDate = $plantingDate; }
    public function setNotes(?string $notes): void { $this->notes = $notes; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['farm_id'] ?? 0), isset($row['crop_id']) && $row['crop_id'] !== '' ? (int) $row['crop_id'] : null, (string) ($row['label'] ?? ''), isset($row['area_ha']) && $row['area_ha'] !== '' ? (float) $row['area_ha'] : null, isset($row['soil_moisture']) && $row['soil_moisture'] !== '' ? (int) $row['soil_moisture'] : null, isset($row['soil_type']) && $row['soil_type'] !== '' ? (string) $row['soil_type'] : null, isset($row['irrigation_type']) && $row['irrigation_type'] !== '' ? (string) $row['irrigation_type'] : null, isset($row['ph']) && $row['ph'] !== '' ? (float) $row['ph'] : null, isset($row['planting_date']) && $row['planting_date'] !== '' ? (string) $row['planting_date'] : null, isset($row['notes']) && $row['notes'] !== '' ? (string) $row['notes'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
