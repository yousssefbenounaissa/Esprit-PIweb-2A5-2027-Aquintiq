<?php
/** Entité « CourseChatMessage » : un message d'une conversation privée entre un apprenant et le formateur d'une formation. Attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans les contrôleurs. */
require_once __DIR__ . '/Model.php';
class CourseChatMessage extends Model {
    private int $id = 0;
    private int $courseId;
    private int $farmerId;
    private int $senderId;
    private string $body;

    public function __construct(int $courseId, int $farmerId, int $senderId, string $body) {
        $this->courseId = $courseId;
        $this->farmerId = $farmerId;
        $this->senderId = $senderId;
        $this->body = $body;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getCourseId(): int { return $this->courseId; }
    public function getFarmerId(): int { return $this->farmerId; }
    public function getSenderId(): int { return $this->senderId; }
    public function getBody(): string { return $this->body; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setCourseId(int $courseId): void { $this->courseId = $courseId; }
    public function setFarmerId(int $farmerId): void { $this->farmerId = $farmerId; }
    public function setSenderId(int $senderId): void { $this->senderId = $senderId; }
    public function setBody(string $body): void { $this->body = $body; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['course_id'] ?? 0), (int) ($row['farmer_id'] ?? 0), (int) ($row['sender_id'] ?? 0), (string) ($row['body'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
