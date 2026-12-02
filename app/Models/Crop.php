<?php
/** Entité « Crop » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/CropController.php. */
require_once __DIR__ . '/Model.php';
class Crop extends Model {
    private int $id = 0;
    private string $name;
    private ?int $waterNeedMm;

    public function __construct(string $name, ?int $waterNeedMm) {
        $this->name = $name;
        $this->waterNeedMm = $waterNeedMm;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getWaterNeedMm(): ?int { return $this->waterNeedMm; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setWaterNeedMm(?int $waterNeedMm): void { $this->waterNeedMm = $waterNeedMm; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((string) ($row['name'] ?? ''), isset($row['water_need_mm']) ? (int) $row['water_need_mm'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
