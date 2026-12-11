<?php
/** Entité « Partnership » (partenariat / convention avec un partenaire). Aucun SQL ici : il est dans controllers/PartnershipController.php. */
require_once __DIR__ . '/Model.php';
class Partnership extends Model {
    public const STATUSES = ['En préparation', 'En cours', 'Terminé'];

    private int $id = 0;
    private int $partnerId;
    private string $title;
    private ?string $description;
    private string $startDate;
    private string $endDate;
    private float $budgetDt;
    private string $status;

    public function __construct(int $partnerId, string $title, ?string $description, string $startDate, string $endDate, float $budgetDt, string $status) {
        $this->partnerId = $partnerId;
        $this->title = $title;
        $this->description = $description;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->budgetDt = $budgetDt;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getPartnerId(): int { return $this->partnerId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): ?string { return $this->description; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getBudgetDt(): float { return $this->budgetDt; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setPartnerId(int $partnerId): void { $this->partnerId = $partnerId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setStartDate(string $startDate): void { $this->startDate = $startDate; }
    public function setEndDate(string $endDate): void { $this->endDate = $endDate; }
    public function setBudgetDt(float $budgetDt): void { $this->budgetDt = $budgetDt; }
    public function setStatus(string $status): void { $this->status = $status; }

    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['partner_id'] ?? 0), (string) ($row['title'] ?? ''), isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null, (string) ($row['start_date'] ?? ''), (string) ($row['end_date'] ?? ''), (float) ($row['budget_dt'] ?? 0), (string) ($row['status'] ?? 'En préparation'));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
