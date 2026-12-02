<?php
/** Entité « ContactMessage » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/ContactMessageController.php. */
require_once __DIR__ . '/Model.php';
class ContactMessage extends Model {
    private int $id = 0;
    private string $name;
    private string $email;
    private string $subject;
    private string $message;

    public function __construct(string $name, string $email, string $subject, string $message) {
        $this->name = $name;
        $this->email = $email;
        $this->subject = $subject;
        $this->message = $message;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getEmail(): string { return $this->email; }
    public function getSubject(): string { return $this->subject; }
    public function getMessage(): string { return $this->message; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setSubject(string $subject): void { $this->subject = $subject; }
    public function setMessage(string $message): void { $this->message = $message; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((string) ($row['name'] ?? ''), (string) ($row['email'] ?? ''), (string) ($row['subject'] ?? ''), (string) ($row['message'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
