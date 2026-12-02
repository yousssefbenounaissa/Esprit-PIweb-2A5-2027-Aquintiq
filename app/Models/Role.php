<?php
/** Entité « Role » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/RoleController.php. */
require_once __DIR__ . '/Model.php';
class Role extends Model {
    private int $id = 0;
    private string $name;

    public function __construct(string $name) {
        $this->name = $name;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((string) ($row['name'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
