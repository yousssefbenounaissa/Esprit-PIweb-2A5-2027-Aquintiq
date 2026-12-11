<?php
/** Entité « PartnerRequest » : demande envoyée depuis le Front Office par une organisation qui veut devenir partenaire (examinée par l'administrateur). */
require_once __DIR__ . '/Model.php';
class PartnerRequest extends Model {
    public const STATUSES = ['En attente', 'Approuvée', 'Refusée'];

    private int $id = 0;
    private string $name;
    private string $type;
    private string $email;
    private ?string $phone;
    private ?string $address;
    private ?string $url;
    private ?string $message;
    private string $status;

    public function __construct(string $name, string $type, string $email, ?string $phone, ?string $address, ?string $url, ?string $message, string $status = 'En attente') {
        $this->name = $name;
        $this->type = $type;
        $this->email = $email;
        $this->phone = $phone;
        $this->address = $address;
        $this->url = $url;
        $this->message = $message;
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
    public function getMessage(): ?string { return $this->message; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setType(string $type): void { $this->type = $type; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function setAddress(?string $address): void { $this->address = $address; }
    public function setUrl(?string $url): void { $this->url = $url; }
    public function setMessage(?string $message): void { $this->message = $message; }
    public function setStatus(string $status): void { $this->status = $status; }
}
