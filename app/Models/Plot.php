<?php
/** Entité « Plot » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/PlotController.php. */
require_once __DIR__ . '/Model.php';
class Plot extends Model {
    private int $id = 0;
    private int $farmId;
    private ?int $cropId;
    private string $label;
    private ?float $areaHa;
    private ?int $soilMoisture;

    public function __construct(int $farmId, ?int $cropId, string $label, ?float $areaHa, ?int $soilMoisture) {
        $this->farmId = $farmId;
        $this->cropId = $cropId;
        $this->label = $label;
        $this->areaHa = $areaHa;
        $this->soilMoisture = $soilMoisture;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getFarmId(): int { return $this->farmId; }
    public function getCropId(): ?int { return $this->cropId; }
    public function getLabel(): string { return $this->label; }
    public function getAreaHa(): ?float { return $this->areaHa; }
    public function getSoilMoisture(): ?int { return $this->soilMoisture; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFarmId(int $farmId): void { $this->farmId = $farmId; }
    public function setCropId(?int $cropId): void { $this->cropId = $cropId; }
    public function setLabel(string $label): void { $this->label = $label; }
    public function setAreaHa(?float $areaHa): void { $this->areaHa = $areaHa; }
    public function setSoilMoisture(?int $soilMoisture): void { $this->soilMoisture = $soilMoisture; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['farm_id'] ?? 0), isset($row['crop_id']) ? (int) $row['crop_id'] : null, (string) ($row['label'] ?? ''), isset($row['area_ha']) ? (float) $row['area_ha'] : null, isset($row['soil_moisture']) ? (int) $row['soil_moisture'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
