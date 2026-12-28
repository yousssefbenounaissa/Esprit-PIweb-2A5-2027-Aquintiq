<?php
/** Entité « IrrigationSchedule » : une programmation d'arrosage (heure, durée, récurrence) d'une zone. Aucun SQL ici : il est dans controllers/IrrigationScheduleController.php. */
require_once __DIR__ . '/Model.php';
class IrrigationSchedule extends Model {
    public const RECURRENCES = ['Une fois', 'Quotidien', 'Hebdomadaire'];
    public const DAYS = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];

    private int $id = 0;
    private int $zoneId;
    private string $name;
    private string $startTime;
    private int $durationMin;
    private string $recurrence;
    private ?string $days;
    private string $startDate;
    private bool $enabled;

    public function __construct(int $zoneId, string $name, string $startTime, int $durationMin, string $recurrence, ?string $days, string $startDate, bool $enabled) {
        $this->zoneId = $zoneId; $this->name = $name; $this->startTime = $startTime; $this->durationMin = $durationMin;
        $this->recurrence = $recurrence; $this->days = $days; $this->startDate = $startDate; $this->enabled = $enabled;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getZoneId(): int { return $this->zoneId; }
    public function getName(): string { return $this->name; }
    public function getStartTime(): string { return $this->startTime; }
    public function getDurationMin(): int { return $this->durationMin; }
    public function getRecurrence(): string { return $this->recurrence; }
    public function getDays(): ?string { return $this->days; }
    public function getStartDate(): string { return $this->startDate; }
    public function isEnabled(): bool { return $this->enabled; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setZoneId(int $zoneId): void { $this->zoneId = $zoneId; }
    public function setName(string $name): void { $this->name = $name; }
    public function setStartTime(string $startTime): void { $this->startTime = $startTime; }
    public function setDurationMin(int $durationMin): void { $this->durationMin = $durationMin; }
    public function setRecurrence(string $recurrence): void { $this->recurrence = $recurrence; }
    public function setDays(?string $days): void { $this->days = $days; }
    public function setStartDate(string $startDate): void { $this->startDate = $startDate; }
    public function setEnabled(bool $enabled): void { $this->enabled = $enabled; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['zone_id'] ?? 0), (string) ($row['name'] ?? ''), (string) ($row['start_time'] ?? ''), (int) ($row['duration_min'] ?? 0),
            (string) ($row['recurrence'] ?? 'Une fois'), isset($row['days']) && $row['days'] !== '' ? (string) $row['days'] : null, (string) ($row['start_date'] ?? ''), !empty($row['enabled']));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
