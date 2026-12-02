<?php
namespace App\Models;

<<<<<<< HEAD
use DateTimeImmutable;
use DateTimeZone;

/**
 * Module Partage d'équipements – entité Réservation (table booking).
 * Clés étrangères : equipment_id → equipment, renter_id → user (le locataire).
 */
=======
>>>>>>> origin/AZIZ-BARBAR
class Booking extends Model
{
    protected static string $table = 'booking';
    protected static array $fillable = ['equipment_id', 'renter_id', 'start_date', 'end_date', 'status'];
<<<<<<< HEAD

    public const STATUSES = ['En attente', 'Confirmée', 'Terminée', 'Annulée'];
    public const ACTIVE   = ['En attente', 'Confirmée'];
    public const MAX_DAYS = 30;   // durée maximale d'une réservation

    /** Date du jour (Tunisie), au format Y-m-d. */
    public static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')))->format('Y-m-d');
    }

    public static function validDate(string $s): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        return $d !== false && $d->format('Y-m-d') === $s;
    }

    /** Nombre de jours facturés (début et fin inclus). */
    public static function days(string $start, string $end): int
    {
        return (int) (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days + 1;
    }

    /**
     * Réservations avec équipement, propriétaire, locataire, nombre de jours et total (DT).
     * Filtres : ['renter_id' => int, 'owner_id' => int, 'equipment_id' => int, 'status' => string]
     */
    public static function details(array $f = []): array
    {
        $sql = 'SELECT b.*, e.name AS equipment_name, e.type AS equipment_type, e.daily_rate_dt, e.owner_id,
                       o.name AS owner_name, r.name AS renter_name,
                       DATEDIFF(b.end_date, b.start_date) + 1 AS days,
                       (DATEDIFF(b.end_date, b.start_date) + 1) * e.daily_rate_dt AS total
                FROM booking b
                JOIN equipment e ON e.id = b.equipment_id
                JOIN user o ON o.id = e.owner_id
                JOIN user r ON r.id = b.renter_id WHERE 1=1';
        $p = [];
        foreach (['renter_id' => 'b.renter_id', 'owner_id' => 'e.owner_id', 'equipment_id' => 'b.equipment_id', 'status' => 'b.status'] as $k => $col) {
            if (isset($f[$k]) && $f[$k] !== '') { $sql .= " AND $col = ?"; $p[] = $f[$k]; }
        }
        $st = self::db()->prepare($sql . ' ORDER BY b.start_date DESC, b.id DESC');
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function findDetails(int $id): ?array
    {
        $st = self::db()->prepare('SELECT b.*, e.owner_id, e.name AS equipment_name FROM booking b JOIN equipment e ON e.id = b.equipment_id WHERE b.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Vrai si une réservation CONFIRMÉE du même équipement chevauche [start, end] (hors réservation $exceptId). */
    public static function overlapsConfirmed(int $equipmentId, string $start, string $end, int $exceptId = 0): bool
    {
        $st = self::db()->prepare("SELECT COUNT(*) FROM booking WHERE equipment_id = ? AND status = 'Confirmée'
                                   AND start_date <= ? AND end_date >= ? AND id <> ?");
        $st->execute([$equipmentId, $end, $start, $exceptId]);
        return (int) $st->fetchColumn() > 0;
    }

    /** Quand une demande est confirmée, les autres demandes en attente sur les mêmes dates sont refusées. */
    public static function cancelPendingOverlaps(int $equipmentId, string $start, string $end, int $exceptId): int
    {
        $st = self::db()->prepare("UPDATE booking SET status = 'Annulée' WHERE equipment_id = ? AND status = 'En attente'
                                   AND start_date <= ? AND end_date >= ? AND id <> ?");
        $st->execute([$equipmentId, $end, $start, $exceptId]);
        return $st->rowCount();
    }

    public static function fromInput(array $in): array
    {
        return [
            'equipment_id' => (int) ($in['equipment_id'] ?? 0),
            'renter_id'    => (int) ($in['renter_id'] ?? 0),
            'start_date'   => trim((string) ($in['start_date'] ?? '')),
            'end_date'     => trim((string) ($in['end_date'] ?? '')),
            'status'       => trim((string) ($in['status'] ?? 'En attente')),
        ];
    }

    /**
     * Règles métier d'une réservation (Front et Back Office). Renvoie [champ => message].
     * $forbidPast : vrai pour une demande faite par un agriculteur (pas de date passée).
     */
    public static function validate(array $d, int $id = 0, bool $forbidPast = true): array
    {
        $e = [];
        $eq = $d['equipment_id'] ? Equipment::find($d['equipment_id']) : null;
        if (!$eq)                                          $e['equipment_id'] = 'Équipement introuvable.';
        if (!$d['renter_id'] || !User::find($d['renter_id'])) $e['renter_id'] = 'Locataire introuvable.';
        if (!in_array($d['status'], self::STATUSES, true)) $e['status'] = 'Statut invalide.';

        $okStart = self::validDate($d['start_date']);
        $okEnd   = self::validDate($d['end_date']);
        if (!$okStart) $e['start_date'] = 'Date de début invalide.';
        if (!$okEnd)   $e['end_date']   = 'Date de fin invalide.';

        if ($okStart && $okEnd) {
            if ($d['end_date'] < $d['start_date'])                       $e['end_date'] = 'La date de fin doit être après la date de début.';
            elseif (self::days($d['start_date'], $d['end_date']) > self::MAX_DAYS) $e['end_date'] = 'Durée maximale : ' . self::MAX_DAYS . ' jours.';
            if ($forbidPast && $d['start_date'] < self::today())         $e['start_date'] = 'La date de début ne peut pas être dans le passé.';
        }

        if ($eq && !isset($e['renter_id']) && (int) $eq['owner_id'] === $d['renter_id'])
            $e['renter_id'] = 'Le propriétaire ne peut pas réserver son propre équipement.';

        $active = in_array($d['status'], self::ACTIVE, true);
        if ($eq && $active && $eq['status'] === 'Maintenance')
            $e['equipment_id'] = 'Cet équipement est en maintenance : réservation impossible.';
        if ($eq && $active && !isset($e['start_date']) && !isset($e['end_date'])
            && self::overlapsConfirmed((int) $eq['id'], $d['start_date'], $d['end_date'], $id))
            $e['start_date'] = 'Déjà réservé (réservation confirmée) sur ces dates.';
        return $e;
    }

    public static function stats(): array
    {
        $r = self::db()->query("SELECT SUM(b.status = 'En attente') AS pending, SUM(b.status = 'Confirmée') AS confirmed,
                                COALESCE(SUM(CASE WHEN b.status IN ('Confirmée','Terminée') THEN (DATEDIFF(b.end_date, b.start_date) + 1) * e.daily_rate_dt END), 0) AS revenue
                                FROM booking b JOIN equipment e ON e.id = b.equipment_id")->fetch();
        return ['pending' => (int) $r['pending'], 'confirmed' => (int) $r['confirmed'], 'revenue' => (float) $r['revenue']];
    }
=======
>>>>>>> origin/AZIZ-BARBAR
}
