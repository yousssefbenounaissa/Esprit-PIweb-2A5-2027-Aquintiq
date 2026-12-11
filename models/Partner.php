<?php
/** Entité « Partner » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans controllers/PartnerController.php. */
require_once __DIR__ . '/Model.php';
class Partner extends Model {
    public const TYPES = ['Coopérative', 'Fournisseur', 'École', 'Institution', 'Autre'];
    public const STATUSES = ['Actif', 'Inactif'];

    private int $id = 0;
    private string $name;
    private string $type;
    private string $email;
    private ?string $phone;
    private ?string $address;
    private ?string $url;
    private ?string $logo;
    private ?string $description;
    private ?string $advantages;
    private string $status;

    public function __construct(string $name, string $type, string $email, ?string $phone, ?string $address, ?string $url, ?string $logo, ?string $description, ?string $advantages, string $status) {
        $this->name = $name;
        $this->type = $type;
        $this->email = $email;
        $this->phone = $phone;
        $this->address = $address;
        $this->url = $url;
        $this->logo = $logo;
        $this->description = $description;
        $this->advantages = $advantages;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getType(): string { return $this->type; }
    public function getEmail(): string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getAddress(): ?string { return $this->address; }
    public function getUrl(): ?string { return $this->url; }
    public function getLogo(): ?string { return $this->logo; }
    public function getDescription(): ?string { return $this->description; }
    public function getAdvantages(): ?string { return $this->advantages; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setType(string $type): void { $this->type = $type; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function setAddress(?string $address): void { $this->address = $address; }
    public function setUrl(?string $url): void { $this->url = $url; }
    public function setLogo(?string $logo): void { $this->logo = $logo; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setAdvantages(?string $advantages): void { $this->advantages = $advantages; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $opt = fn(string $k) => isset($row[$k]) && $row[$k] !== '' ? (string) $row[$k] : null;
        $obj = new self((string) ($row['name'] ?? ''), (string) ($row['type'] ?? 'Autre'), (string) ($row['email'] ?? ''), $opt('phone'), $opt('address'), $opt('url'), $opt('logo'), $opt('description'), $opt('advantages'), (string) ($row['status'] ?? 'Actif'));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
