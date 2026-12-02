<?php
/** Entité « Farm » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/FarmController.php. */
require_once __DIR__ . '/Model.php';
class Farm extends Model {
    private int $id = 0;
    private int $ownerId;
    private ?int $technicianId;
    private string $name;
    private ?string $region;
    private ?float $areaHa;

    public function __construct(int $ownerId, ?int $technicianId, string $name, ?string $region, ?float $areaHa) {
        $this->ownerId = $ownerId;
        $this->technicianId = $technicianId;
        $this->name = $name;
        $this->region = $region;
        $this->areaHa = $areaHa;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getOwnerId(): int { return $this->ownerId; }
    public function getTechnicianId(): ?int { return $this->technicianId; }
    public function getName(): string { return $this->name; }
    public function getRegion(): ?string { return $this->region; }
    public function getAreaHa(): ?float { return $this->areaHa; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setOwnerId(int $ownerId): void { $this->ownerId = $ownerId; }
    public function setTechnicianId(?int $technicianId): void { $this->technicianId = $technicianId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setRegion(?string $region): void { $this->region = $region; }
    public function setAreaHa(?float $areaHa): void { $this->areaHa = $areaHa; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['owner_id'] ?? 0), isset($row['technician_id']) ? (int) $row['technician_id'] : null, (string) ($row['name'] ?? ''), isset($row['region']) ? (string) $row['region'] : null, isset($row['area_ha']) ? (float) $row['area_ha'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
