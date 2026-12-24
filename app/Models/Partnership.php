<?php
class Partnership {
    private ?int $id = null;
    private int $partnerId;
    private string $title;
    private string $description;
    private string $startDate;
    private string $endDate;
    private float $budgetDt;
    private string $status;

    public function __construct(int $partnerId, string $title, string $description, string $startDate, string $endDate, float $budgetDt, string $status) {
        $this->partnerId = $partnerId;
        $this->title = $title;
        $this->description = $description;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->budgetDt = $budgetDt;
        $this->status = $status;
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getPartnerId(): int { return $this->partnerId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getBudgetDt(): float { return $this->budgetDt; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setPartnerId(int $partnerId): void { $this->partnerId = $partnerId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setStartDate(string $startDate): void { $this->startDate = $startDate; }
    public function setEndDate(string $endDate): void { $this->endDate = $endDate; }
    public function setBudgetDt(float $budgetDt): void { $this->budgetDt = $budgetDt; }
    public function setStatus(string $status): void { $this->status = $status; }
}
