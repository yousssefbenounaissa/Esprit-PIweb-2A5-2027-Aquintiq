<?php
/** Entité « PlanTask » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans app/Controllers/PlanTaskController.php. */
require_once __DIR__ . '/Model.php';
class PlanTask extends Model {
    private int $id = 0;
    private int $planId;
    private string $title;
    private ?string $dueDate;
    private bool $done;

    public function __construct(int $planId, string $title, ?string $dueDate, bool $done) {
        $this->planId = $planId;
        $this->title = $title;
        $this->dueDate = $dueDate;
        $this->done = $done;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getPlanId(): int { return $this->planId; }
    public function getTitle(): string { return $this->title; }
    public function getDueDate(): ?string { return $this->dueDate; }
    public function getDone(): bool { return $this->done; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setPlanId(int $planId): void { $this->planId = $planId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDueDate(?string $dueDate): void { $this->dueDate = $dueDate; }
    public function setDone(bool $done): void { $this->done = $done; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['plan_id'] ?? 0), (string) ($row['title'] ?? ''), isset($row['due_date']) ? (string) $row['due_date'] : null, (bool) ($row['done'] ?? false));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
