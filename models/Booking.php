<?php
/** Entité « Booking » : attributs privés, constructeur, getters et setters (comme l'exemple du prof). Aucun SQL ici : il est dans controllers/BookingController.php. */
require_once __DIR__ . '/Model.php';
class Booking extends Model {
    public const STATUSES = ['En attente', 'Confirmée', 'Terminée', 'Annulée'];
    public const ACTIVE = ['En attente', 'Confirmée'];
    public const MAX_DAYS = 30;   // durée maximale d'une réservation

    private int $id = 0;
    private int $equipmentId;
    private int $renterId;
    private string $startDate;
    private string $endDate;
    private string $status;

    public function __construct(int $equipmentId, int $renterId, string $startDate, string $endDate, string $status) {
        $this->equipmentId = $equipmentId;
        $this->renterId = $renterId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->status = $status;
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getEquipmentId(): int { return $this->equipmentId; }
    public function getRenterId(): int { return $this->renterId; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getStatus(): string { return $this->status; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setEquipmentId(int $equipmentId): void { $this->equipmentId = $equipmentId; }
    public function setRenterId(int $renterId): void { $this->renterId = $renterId; }
    public function setStartDate(string $startDate): void { $this->startDate = $startDate; }
    public function setEndDate(string $endDate): void { $this->endDate = $endDate; }
    public function setStatus(string $status): void { $this->status = $status; }

    // Transforme une ligne SQL (tableau associatif) en objet
    public static function fromArray(array $row): self {
        $obj = new self((int) ($row['equipment_id'] ?? 0), (int) ($row['renter_id'] ?? 0), (string) ($row['start_date'] ?? ''), (string) ($row['end_date'] ?? ''), (string) ($row['status'] ?? ''));
        if (isset($row['id'])) { $obj->setId((int) $row['id']); }
        return $obj;
    }
}
