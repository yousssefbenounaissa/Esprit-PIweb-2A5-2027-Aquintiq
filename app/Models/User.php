<?php
/** Entité « User » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/UserController.php. */
require_once __DIR__ . '/Model.php';
class User extends Model {
    private int $id = 0;
    private int $roleId;
    private string $name;
    private string $email;
    private string $passwordHash;
    private ?string $phone;
    private ?string $photo;

    public function __construct(int $roleId, string $name, string $email, string $passwordHash, ?string $phone, ?string $photo) {
        $this->roleId = $roleId;
        $this->name = $name;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->phone = $phone;
        $this->photo = $photo;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getRoleId(): int { return $this->roleId; }
    public function getName(): string { return $this->name; }
    public function getEmail(): string { return $this->email; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getPhone(): ?string { return $this->phone; }
    public function getPhoto(): ?string { return $this->photo; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setRoleId(int $roleId): void { $this->roleId = $roleId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setPasswordHash(string $passwordHash): void { $this->passwordHash = $passwordHash; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function setPhoto(?string $photo): void { $this->photo = $photo; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['role_id'] ?? 0), (string) ($row['name'] ?? ''), (string) ($row['email'] ?? ''), (string) ($row['password_hash'] ?? ''), isset($row['phone']) ? (string) $row['phone'] : null, isset($row['photo']) ? (string) $row['photo'] : null);
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
