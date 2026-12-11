<?php
/** Entité « PlantingPlan » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans controllers/PlantingPlanController.php. */
require_once __DIR__ . '/Model.php';
class PlantingPlan extends Model {
    public const SEASONS = ['Automne', 'Hiver', 'Printemps', 'Été'];
    private int $id = 0;
    private int $farmId;
    private int $cropId;
    private ?string $season;
    private ?string $startDate;
    private ?string $endDate;

    public function __construct(int $farmId, int $cropId, ?string $season, ?string $startDate, ?string $endDate) {
        $this->farmId = $farmId;
        $this->cropId = $cropId;
        $this->season = $season;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getFarmId(): int { return $this->farmId; }
    public function getCropId(): int { return $this->cropId; }
    public function getSeason(): ?string { return $this->season; }
    public function getStartDate(): ?string { return $this->startDate; }
    public function getEndDate(): ?string { return $this->endDate; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFarmId(int $farmId): void { $this->farmId = $farmId; }
    public function setCropId(int $cropId): void { $this->cropId = $cropId; }
    public function setSeason(?string $season): void { $this->season = $season; }
    public function setStartDate(?string $startDate): void { $this->startDate = $startDate; }
    public function setEndDate(?string $endDate): void { $this->endDate = $endDate; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['farm_id'] ?? 0), (int) ($row['crop_id'] ?? 0), isset($row['season']) ? (string) $row['season'] : null, isset($row['start_date']) ? (string) $row['start_date'] : null, isset($row['end_date']) ? (string) $row['end_date'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
