<?php
/** Entité « Partner » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/PartnerController.php. */
require_once __DIR__ . '/Model.php';
class Partner extends Model {
    private int $id = 0;
    private string $name;
    private ?string $logo;
    private string $type;
    private ?string $url;
    private string $status;

    public function __construct(string $name, ?string $logo, string $type, ?string $url, string $status) {
        $this->name = $name;
        $this->logo = $logo;
        $this->type = $type;
        $this->url = $url;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getLogo(): ?string { return $this->logo; }
    public function getType(): string { return $this->type; }
    public function getUrl(): ?string { return $this->url; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setLogo(?string $logo): void { $this->logo = $logo; }
    public function setType(string $type): void { $this->type = $type; }
    public function setUrl(?string $url): void { $this->url = $url; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((string) ($row['name'] ?? ''), isset($row['logo']) ? (string) $row['logo'] : null, (string) ($row['type'] ?? ''), isset($row['url']) ? (string) $row['url'] : null, (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
