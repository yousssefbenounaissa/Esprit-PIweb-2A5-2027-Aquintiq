<?php
/** Entité « Farm » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans controllers/FarmController.php. */
require_once __DIR__ . '/Model.php';
class Farm extends Model {
    /** Limites de la Tunisie (la carte et la validation refusent un point en dehors). */
    public const LAT_MIN = 30.0; public const LAT_MAX = 37.6; public const LNG_MIN = 7.3; public const LNG_MAX = 11.8;
    public const WATER_SOURCES = ['Puits', 'Forage', 'Réseau SONEDE', 'Barrage / oued', 'Eau de pluie'];

    private int $id = 0;
    private int $ownerId;
    private ?int $technicianId;
    private string $name;
    private ?string $region;
    private ?float $areaHa;
    private ?string $waterSource;
    private ?string $description;
    private ?float $latitude;
    private ?float $longitude;

    public function __construct(int $ownerId, ?int $technicianId, string $name, ?string $region, ?float $areaHa, ?string $waterSource, ?string $description, ?float $latitude = null, ?float $longitude = null) {
        $this->ownerId = $ownerId;
        $this->technicianId = $technicianId;
        $this->name = $name;
        $this->region = $region;
        $this->areaHa = $areaHa;
        $this->waterSource = $waterSource;
        $this->description = $description;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getOwnerId(): int { return $this->ownerId; }
    public function getTechnicianId(): ?int { return $this->technicianId; }
    public function getName(): string { return $this->name; }
    public function getRegion(): ?string { return $this->region; }
    public function getAreaHa(): ?float { return $this->areaHa; }
    public function getWaterSource(): ?string { return $this->waterSource; }
    public function getDescription(): ?string { return $this->description; }
    public function getLatitude(): ?float { return $this->latitude; }
    public function getLongitude(): ?float { return $this->longitude; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setOwnerId(int $ownerId): void { $this->ownerId = $ownerId; }
    public function setTechnicianId(?int $technicianId): void { $this->technicianId = $technicianId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setRegion(?string $region): void { $this->region = $region; }
    public function setAreaHa(?float $areaHa): void { $this->areaHa = $areaHa; }
    public function setWaterSource(?string $waterSource): void { $this->waterSource = $waterSource; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setLatitude(?float $latitude): void { $this->latitude = $latitude; }
    public function setLongitude(?float $longitude): void { $this->longitude = $longitude; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['owner_id'] ?? 0), isset($row['technician_id']) && $row['technician_id'] !== '' ? (int) $row['technician_id'] : null, (string) ($row['name'] ?? ''), isset($row['region']) && $row['region'] !== '' ? (string) $row['region'] : null, isset($row['area_ha']) && $row['area_ha'] !== '' ? (float) $row['area_ha'] : null, isset($row['water_source']) && $row['water_source'] !== '' ? (string) $row['water_source'] : null, isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null, isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null, isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
